<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModelConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiModelConfigController extends Controller
{
    /**
     * Display all AI model configurations.
     */
    public function index(): View
    {
        $configs = AiModelConfig::query()
            ->latest()
            ->get();

        return view('admin.ai-model-configs.index', [
            'configs' => $configs,
        ]);
    }

    /**
     * Show the form for creating a configuration.
     */
    public function create(): View
    {
        return view('admin.ai-model-configs.create');
    }

    /**
     * Store a new AI model configuration.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:255'],
            'base_url' => ['nullable', 'url', 'max:2048'],
            'api_key' => ['nullable', 'string', 'max:10000'],
            'request_parameters' => ['nullable', 'json'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        AiModelConfig::create([
            'name' => $validated['name'],
            'provider' => $validated['provider'],
            'model' => $validated['model'],
            'base_url' => $validated['base_url'] ?? null,
            'api_key' => $validated['api_key'] ?? null,
            'request_parameters' => $this->decodeRequestParameters(
                $validated['request_parameters'] ?? null
            ),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.ai-model-configs.index')
            ->with(
                'success',
                'The AI model configuration has been added successfully.'
            );
    }

    /**
     * Show the form for editing a configuration.
     */
    public function edit(AiModelConfig $aiModelConfig): View
    {
        return view('admin.ai-model-configs.edit', [
            'config' => $aiModelConfig,
        ]);
    }

    /**
     * Update an existing AI model configuration without affecting other models.
     */
    public function update(
        Request $request,
        AiModelConfig $aiModelConfig
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:255'],
            'base_url' => ['nullable', 'url', 'max:2048'],
            'api_key' => ['nullable', 'string', 'max:10000'],
            'request_parameters' => ['nullable', 'json'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data = [
            'name' => $validated['name'],
            'provider' => $validated['provider'],
            'model' => $validated['model'],
            'base_url' => $validated['base_url'] ?? null,
            'request_parameters' => $this->decodeRequestParameters(
                $validated['request_parameters'] ?? null
            ),
            'is_active' => $request->boolean('is_active'),
        ];

        /*
         * A blank API Key means:
         * keep the currently stored encrypted key.
         */
        if (! empty($validated['api_key'])) {
            $data['api_key'] = $validated['api_key'];
        }

        $aiModelConfig->update($data);

        return redirect()
            ->route('admin.ai-model-configs.index')
            ->with(
                'success',
                'The AI model configuration has been updated successfully.'
            );
    }

    /**
     * Activate this configuration without deactivating other models.
     */
    public function activate(
        AiModelConfig $aiModelConfig
    ): RedirectResponse {
        $aiModelConfig->update([
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.ai-model-configs.index')
            ->with(
                'success',
                'The AI model configuration has been activated successfully.'
            );
    }

    /**
     * Deactivate a configuration.
     */
    public function deactivate(
        AiModelConfig $aiModelConfig
    ): RedirectResponse {
        $aiModelConfig->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.ai-model-configs.index')
            ->with(
                'success',
                'The AI model configuration has been deactivated successfully.'
            );
    }

    /**
     * Delete an AI model configuration.
     */
    public function destroy(
        AiModelConfig $aiModelConfig
    ): RedirectResponse {
        $aiModelConfig->delete();

        return redirect()
            ->route('admin.ai-model-configs.index')
            ->with(
                'success',
                'The AI model configuration has been deleted successfully.'
            );
    }

    /**
     * Convert JSON request parameters into an array for storage.
     */
    private function decodeRequestParameters(
        ?string $parameters
    ): ?array {
        if (blank($parameters)) {
            return null;
        }

        return json_decode(
            $parameters,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
