import { describe, expect, it } from 'vite-plus/test';
import en from '../../../lang/en.json';
import my from '../../../lang/my.json';

function keys(node: object, prefix = ''): string[] {
    return Object.entries(node).flatMap(([key, value]) =>
        typeof value === 'object'
            ? keys(value, `${prefix}${key}.`)
            : [`${prefix}${key}`],
    );
}

describe('UI translations', () => {
    it('defines the same keys in both languages', () => {
        expect(keys(my).sort()).toEqual(keys(en).sort());
    });
});
