<?php

use App\Domain\Recommendation\AnswerItemPicker;
use App\Domain\Recommendation\ConfidenceScorer;
use App\Domain\Recommendation\EngineData;
use App\Domain\Recommendation\EngineRules;
use App\Domain\Recommendation\PhasePlacer;
use App\Domain\Recommendation\ThreatProfiler;

/** The rules shipped in the sample package. */
function sampleRules(): EngineRules
{
    $path = dirname(__DIR__, 3).'/database/sample-data/04-BUILD-KNOWLEDGE/in-game-recommendation/ingame-rules.json';

    return new EngineRules(json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR));
}

/**
 * @param  array<string, array<string, mixed>>  $heroes  code => [traits, roles, primary]
 * @param  array<string, array<string, mixed>>  $overrides
 */
function engineData(array $heroes, array $overrides = []): EngineData
{
    $built = [];
    foreach ($heroes as $code => $hero) {
        $built[$code] = [
            'name' => $hero['name'] ?? "Hero {$code}",
            'primary' => $hero['primary'] ?? 'AGI',
            'traits' => array_fill_keys($hero['traits'] ?? [], ['basis' => 'TOOLTIP']),
            'roles' => $hero['roles'] ?? ['Carry'],
        ];
    }

    $matchups = [];
    foreach (array_keys($heroes) as $a) {
        foreach (array_keys($heroes) as $b) {
            $matchups[$a][$b] = 0.0;
        }
    }

    return new EngineData(...[
        'version' => '6.83se',
        'heroes' => $built,
        'matchups' => $matchups,
        'builds' => [],
        'ownClaims' => [],
        'threatRules' => [],
        'items' => [],
        ...$overrides,
    ]);
}

function threatRule(array $answerItems, array $hook = [], string $status = 'PROVISIONAL'): array
{
    return ['claim_id' => 'SI-TEST', 'status' => $status, 'answer_items' => $answerItems, 'hook' => $hook];
}

function buildItem(string $id, string $source, ?string $status = null, ?string $name = null): array
{
    return ['item_id' => $id, 'item_name' => $name ?? "Item {$id}", 'cost' => 100, 'source' => $source,
        'ref' => null, 'knowledge_status' => $status, 'reason' => 'base', 'changed' => false];
}

function add(string $id, string $phase, string $name = 'New'): array
{
    return ['item_id' => $id, 'item_name' => $name, 'cost' => 500, 'phase' => $phase, 'threat' => 'T',
        'reason' => ['en' => 'why', 'my' => 'ဘာကြောင့်'], 'confidence' => ['score' => 0.5, 'label' => 'HIGH'], 'refs' => ['SI-TEST']];
}

/** A build with the target number of items in every phase. */
function fullBuild(array $phases = []): array
{
    $build = [];
    foreach (['START' => 4, 'EARLY' => 3, 'CORE' => 3, 'LATE' => 6] as $phase => $count) {
        $build[$phase] = $phases[$phase] ?? array_map(fn (int $i) => buildItem("{$phase}{$i}", 'TEMPLATE'), range(1, $count));
    }

    return $build;
}

describe('ThreatProfiler', function () {
    test('a hook names the enemy before its traits do, and counters add weight', function () {
        $data = engineData([
            'ME' => [],
            'E1' => ['traits' => ['STUN']],
            'E2' => ['traits' => ['SILENCE']],
            'E3' => [],
        ], [
            'threatRules' => ['DISABLES' => threatRule([], ['E3' => 'hex'])],
        ]);
        $data = new EngineData(...[...get_object_vars($data), 'matchups' => ['ME' => ['E1' => -2.0, 'E2' => 0.0, 'E3' => 0.0]]]);

        $threats = (new ThreatProfiler)->profile($data, sampleRules(), 'ME', ['E1', 'E2', 'E3']);

        // 3 enemies + 0.5 for E1 (score <= -1.5) + 0.5 because ME has no ESCAPE/BLINK.
        expect($threats)->toHaveCount(1)
            ->and($threats[0]['weight'])->toBe(4.0)
            ->and(array_column($threats[0]['enemies'], 'basis'))->toBe(['TOOLTIP', 'TOOLTIP', 'MAP_CLAIM'])
            ->and($threats[0]['enemies'][2]['detail'])->toBe('hex');
    });

    test('a threat below its minimum weight is left out', function () {
        $data = engineData(['ME' => ['traits' => ['BLINK']], 'E1' => ['traits' => ['STUN']]], [
            'threatRules' => ['DISABLES' => threatRule([])],
        ]);

        expect((new ThreatProfiler)->profile($data, sampleRules(), 'ME', ['E1']))->toBe([]);
    });
});

describe('AnswerItemPicker', function () {
    $picker = fn () => new AnswerItemPicker(new ConfidenceScorer);
    $threat = fn (string $name, float $weight = 1.0) => [
        'threat' => $name, 'weight' => $weight, 'rule' => 'SI-TEST', 'rule_status' => 'PROVISIONAL',
        'enemies' => [['hero_id' => 'E1', 'name' => 'Enemy', 'basis' => 'TOOLTIP', 'detail' => 'X', 'matchup_vs_me' => 0.0]],
    ];

    test('an item named by my own build claim wins over a cheaper generic one', function () use ($picker, $threat) {
        $data = engineData(['ME' => [], 'E1' => []], [
            'threatRules' => ['INVISIBILITY' => threatRule(['DETECTION' => [
                ['item_id' => 'CHEAP', 'category_status' => 'PROVISIONAL'],
                ['item_id' => 'MINE', 'category_status' => 'PROVISIONAL'],
            ]])],
            'items' => [
                'CHEAP' => ['name' => 'Cheap', 'cost' => 100, 'groups' => []],
                'MINE' => ['name' => 'Mine', 'cost' => 2000, 'groups' => []],
            ],
            'ownClaims' => ['ME' => ['MINE' => ['claim_id' => 'HB-1', 'phase' => 'CORE', 'status' => 'PROVISIONAL']]],
        ]);

        $adds = $picker()->pick($data, sampleRules(), 'ME', [], [$threat('INVISIBILITY')])['adds'];

        expect($adds)->toHaveCount(1)
            ->and($adds[0]['item_id'])->toBe('MINE')
            ->and($adds[0]['phase'])->toBe('CORE')
            ->and($adds[0]['reason']['en'])->toContain('a build claim for this hero names it (HB-1)');
    });

    test('with a support ally, a core takes only the personal answer and a note names the support', function () use ($picker, $threat) {
        $rules = sampleRules();
        $personal = $rules->table('personal_answer')['INVISIBILITY'][0];
        $data = engineData(['ME' => [], 'SUP' => ['roles' => ['Support'], 'name' => 'Helper'], 'E1' => []], [
            'threatRules' => ['INVISIBILITY' => threatRule(['DETECTION' => [
                ['item_id' => 'GEM', 'category_status' => 'PROVISIONAL'],
                ['item_id' => $personal, 'category_status' => 'PROVISIONAL'],
            ]])],
            'items' => [
                'GEM' => ['name' => 'Gem', 'cost' => 900, 'groups' => []],
                $personal => ['name' => 'Dust', 'cost' => 180, 'groups' => []],
            ],
        ]);

        $result = $picker()->pick($data, $rules, 'ME', ['SUP'], [$threat('INVISIBILITY')]);

        expect(array_column($result['adds'], 'item_id'))->toBe([$personal])
            ->and($result['team_notes'][0]['en'])->toContain('job of Helper');
    });

    test('a support skips an answer it cannot afford and leaves a note for the cores', function () use ($picker, $threat) {
        $data = engineData(['ME' => ['roles' => ['Support']], 'E1' => []], [
            'threatRules' => ['MAGIC_DAMAGE' => threatRule(['MAGIC_IMMUNITY' => [['item_id' => 'BKB', 'category_status' => 'PROVISIONAL']]])],
            'items' => ['BKB' => ['name' => 'Black King Bar', 'cost' => 3975, 'groups' => []]],
        ]);

        $result = $picker()->pick($data, sampleRules(), 'ME', [], [$threat('MAGIC_DAMAGE')]);

        expect($result['adds'])->toBe([])
            ->and($result['team_notes'][0]['en'])->toContain('your cores should carry them (e.g. Black King Bar)');
    });

    test('two threats with the same answer share one item with both reasons', function () use ($picker, $threat) {
        $answer = ['MAGIC_IMMUNITY' => [['item_id' => 'BKB', 'category_status' => 'PROVISIONAL']]];
        $data = engineData(['ME' => [], 'E1' => []], [
            'threatRules' => ['DISABLES' => threatRule($answer), 'MAGIC_DAMAGE' => threatRule($answer)],
            'items' => ['BKB' => ['name' => 'Black King Bar', 'cost' => 3975, 'groups' => []]],
        ]);

        $adds = $picker()->pick($data, sampleRules(), 'ME', [], [$threat('DISABLES', 4.0), $threat('MAGIC_DAMAGE')])['adds'];

        // The urgent threat (weight >= 3.5) moves the LATE item to CORE; the merge keeps it.
        expect($adds)->toHaveCount(1)
            ->and($adds[0]['threat'])->toBe('DISABLES+MAGIC_DAMAGE')
            ->and($adds[0]['phase'])->toBe('CORE')
            ->and(substr_count($adds[0]['reason']['en'], 'Against'))->toBe(2);
    });
});

describe('PhasePlacer', function () {
    test('the most replaceable item goes first: template before AI build', function () {
        $build = fullBuild(['CORE' => [buildItem('A', 'AI_BUILD'), buildItem('T', 'TEMPLATE'), buildItem('O', 'OWN_CLAIM')]]);

        $result = (new PhasePlacer)->place(sampleRules(), $build, [add('NEW', 'CORE')]);

        expect(array_column($result['build']['CORE'], 'item_id'))->toBe(['A', 'O', 'NEW'])
            ->and($result['dropped'][0])->toMatchArray(['from' => 'CORE', 'replaced_by' => 'New'])
            ->and($result['dropped'][0]['item']['item_id'])->toBe('T');
    });

    test('own claims are kept outside LATE: the new item is an extra', function () {
        $build = fullBuild(['CORE' => [buildItem('O1', 'OWN_CLAIM'), buildItem('O2', 'OWN_CLAIM'), buildItem('O3', 'OWN_CLAIM')]]);

        $result = (new PhasePlacer)->place(sampleRules(), $build, [add('NEW', 'CORE')]);

        expect($result['build']['CORE'])->toHaveCount(4)
            ->and($result['build']['CORE'][3])->toMatchArray(['item_id' => 'NEW', 'overflow' => true])
            ->and($result['dropped'])->toBe([]);
    });

    test('in LATE the weakest own claim can be replaced', function () {
        $late = [buildItem('V', 'OWN_CLAIM', 'VERIFIED'), buildItem('P', 'OWN_CLAIM', 'PROVISIONAL')];
        foreach (range(1, 4) as $i) {
            $late[] = buildItem("S{$i}", 'OWN_CLAIM', 'STRONGLY_SUPPORTED');
        }

        $result = (new PhasePlacer)->place(sampleRules(), fullBuild(['LATE' => $late]), [add('NEW', 'LATE')]);

        expect($result['dropped'][0]['item']['item_id'])->toBe('P')
            ->and($result['build']['LATE'])->toHaveCount(6);
    });

    test('the first boots in EARLY are never replaced', function () {
        $build = fullBuild(['EARLY' => [buildItem('B', 'TEMPLATE', null, 'Boots of Speed'), buildItem('A', 'AI_BUILD'), buildItem('R', 'ROLE_TIMING')]]);

        $result = (new PhasePlacer)->place(sampleRules(), $build, [add('NEW', 'EARLY')]);

        expect($result['dropped'][0]['item']['item_id'])->toBe('A');
    });

    test('an item already bought later moves earlier and the gap is refilled', function () {
        $build = fullBuild();
        $build['LATE'][0] = buildItem('BKB', 'OWN_CLAIM');

        $result = (new PhasePlacer)->place(sampleRules(), $build, [add('BKB', 'CORE')]);
        $late = $result['build']['LATE'];

        expect($result['build']['CORE'][2])->toMatchArray(['item_id' => 'BKB', 'moved_from' => 'LATE'])
            ->and($late)->toHaveCount(6)
            ->and(end($late))->toMatchArray(['item_id' => 'CORE1', 'refilled' => true, 'changed' => false])
            ->and($result['dropped'])->toBe([]);
    });

    test('an item already bought in time is kept with the new reason', function () {
        $build = fullBuild();
        $build['EARLY'][1] = buildItem('DUST', 'TEMPLATE');

        $result = (new PhasePlacer)->place(sampleRules(), $build, [add('DUST', 'CORE')]);

        expect($result['build']['EARLY'][1])->toMatchArray(['item_id' => 'DUST', 'changed' => true, 'source' => 'TEMPLATE', 'reason' => ['en' => 'why', 'my' => 'ဘာကြောင့်']]);
    });
});

test('confidence labels follow the thresholds of the rules', function () {
    $threat = ['rule_status' => 'PROVISIONAL', 'enemies' => [['basis' => 'MAP_CLAIM']]];
    $scorer = new ConfidenceScorer;

    // 0.9 x 0.75 x 0.75 x fit
    expect($scorer->score(sampleRules(), $threat, 'PROVISIONAL', 1.0))->toBe(['score' => 0.51, 'label' => 'HIGH'])
        ->and($scorer->score(sampleRules(), $threat, 'PROVISIONAL', 0.85)['label'])->toBe('MEDIUM')
        ->and($scorer->score(sampleRules(), $threat, 'PROVISIONAL', 0.4)['label'])->toBe('LOW');
});
