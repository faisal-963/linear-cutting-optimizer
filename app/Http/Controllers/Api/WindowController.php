<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WindowCutListRequest;
use App\Http\Resources\CutItemResource;
use App\Services\Cutting\WindowCutListGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The generator comes in through the methods, not the constructor: its piece names are in the language of
 * the request, and Laravel may keep one controller instance for several requests (tests, Octane).
 */
class WindowController extends Controller
{
    /** Window types the helper knows, for building a dropdown. */
    public function types(WindowCutListGenerator $generator): JsonResponse
    {
        $types = collect($generator->types())
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
            ->values();

        return response()->json(['data' => $types]);
    }

    public function cutList(WindowCutListRequest $request, WindowCutListGenerator $generator): AnonymousResourceCollection
    {
        $items = $generator->generate(
            $request->validated('type'),
            (int) $request->validated('width'),
            (int) $request->validated('height'),
            (int) ($request->validated('quantity') ?? 1),
            $request->validated('reference'),
        );

        return CutItemResource::collection($items);
    }
}
