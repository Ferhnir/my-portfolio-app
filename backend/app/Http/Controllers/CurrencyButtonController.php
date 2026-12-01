<?php

namespace App\Http\Controllers;

use App\Http\Requests\CurrencyButtonRequest;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class CurrencyButtonController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function show(): JsonResponse
    {
        $this->authorize('viewAny', Setting::class);

        return $this->success(data: [
            'currencies' => $this->settings->currencyButtons(),
        ]);
    }

    public function update(CurrencyButtonRequest $request): JsonResponse
    {
        $this->authorize('update', Setting::class);

        return $this->success(data: [
            'currencies' => $this->settings->saveCurrencyButtons($request->validated('currencies')),
        ]);
    }
}
