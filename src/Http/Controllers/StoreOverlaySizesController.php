<?php

namespace Boonstoppel\LivewireOverlays\Http\Controllers;

use Boonstoppel\LivewireOverlays\Http\Requests\StoreOverlaySizesRequest;
use Boonstoppel\LivewireOverlays\Support\OverlaySizeStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class StoreOverlaySizesController extends Controller
{
    public function __invoke(StoreOverlaySizesRequest $request, OverlaySizeStore $store): JsonResponse
    {
        $store->remember((int) $request->user()->getAuthIdentifier(), $request->validated('sizes'));

        return response()->json(['saved' => true]);
    }
}
