<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\HomeExample;
use App\Domain\Catalog\VersionCatalog;
use App\Http\Middleware\ResolveGameVersion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request, VersionCatalog $versions, HomeExample $example): Response
    {
        $version = $versions->find((string) $request->attributes->get(ResolveGameVersion::ATTRIBUTE));

        return Inertia::render('Home', ['example' => $example->build($version)]);
    }
}
