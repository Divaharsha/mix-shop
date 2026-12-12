<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerImageRequest;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->settings->all() + ['hero_image_url' => $this->settings->heroImageUrl()]]);
    }

    public function heroImage(BannerImageRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->settings->replaceHeroImage($request->file('image')),
            'message' => __('messages.admin.saved'),
        ]);
    }

    public function removeHeroImage(): JsonResponse
    {
        return response()->json([
            'data' => $this->settings->replaceHeroImage(null),
            'message' => __('messages.admin.deleted'),
        ]);
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->settings->update($request->validated()),
            'message' => __('messages.admin.saved'),
        ]);
    }
}
