<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromptTemplate;
use App\Models\PromptTemplateVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PromptTemplateController extends Controller
{
    /**
     * Display prompt templates with their latest versions.
     */
    public function index(): View
    {
        $templates = PromptTemplate::query()
            ->with('latestVersion')
            ->latest()
            ->get();

        return view('admin.prompt-templates.index', [
            'templates' => $templates,
        ]);
    }

    /**
     * Show form for creating a prompt template.
     */
    public function create(): View
    {
        return view('admin.prompt-templates.create');
    }

    /**
     * Store a new prompt template and create Version 1.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:prompt_templates,slug'],
            'description' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $slug = filled($validated['slug'] ?? null)
                ? Str::slug($validated['slug'])
                : Str::slug($validated['name']);

            $template = PromptTemplate::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            $template->versions()->create([
                'version' => 1,
                'content' => $validated['content'],
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('admin.prompt-templates.index')
            ->with(
                'success',
                'Prompt template created successfully with Version 1.'
            );
    }

    /**
     * Show template details and version history.
     */
    public function show(PromptTemplate $promptTemplate): View
    {
        $promptTemplate->load([
            'versions.creator',
        ]);

        return view('admin.prompt-templates.show', [
            'template' => $promptTemplate,
        ]);
    }

    /**
     * Show form for editing prompt template metadata.
     */
    public function edit(PromptTemplate $promptTemplate): View
    {
        $promptTemplate->load('latestVersion');

        return view('admin.prompt-templates.edit', [
            'template' => $promptTemplate,
        ]);
    }

    /**
     * Update prompt template metadata.
     *
     * Prompt content is not overwritten here.
     * New content must be stored as a new version.
     */
    public function update(
        Request $request,
        PromptTemplate $promptTemplate
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $promptTemplate->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.prompt-templates.index')
            ->with(
                'success',
                'Prompt template updated successfully.'
            );
    }

    /**
     * Create a new version for an existing prompt template.
     */
    public function storeVersion(
        Request $request,
        PromptTemplate $promptTemplate
    ): RedirectResponse {
        $validated = $request->validate([
            'content' => ['required', 'string'],
        ]);

        DB::transaction(function () use (
            $validated,
            $promptTemplate
        ): void {
            $latestVersion = $promptTemplate
                ->versions()
                ->lockForUpdate()
                ->max('version');

            $nextVersion = ((int) $latestVersion) + 1;

            PromptTemplateVersion::create([
                'prompt_template_id' => $promptTemplate->id,
                'version' => $nextVersion,
                'content' => $validated['content'],
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('admin.prompt-templates.show', $promptTemplate)
            ->with(
                'success',
                'A new prompt version has been created successfully.'
            );
    }

    /**
     * Activate a prompt template.
     */
    public function activate(
        PromptTemplate $promptTemplate
    ): RedirectResponse {
        $promptTemplate->update([
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.prompt-templates.index')
            ->with(
                'success',
                'Prompt template activated successfully.'
            );
    }

    /**
     * Deactivate a prompt template.
     */
    public function deactivate(
        PromptTemplate $promptTemplate
    ): RedirectResponse {
        $promptTemplate->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.prompt-templates.index')
            ->with(
                'success',
                'Prompt template deactivated successfully.'
            );
    }

    /**
     * Delete a prompt template and all of its versions.
     */
    public function destroy(
        PromptTemplate $promptTemplate
    ): RedirectResponse {
        $promptTemplate->delete();

        return redirect()
            ->route('admin.prompt-templates.index')
            ->with(
                'success',
                'Prompt template deleted successfully.'
            );
    }
}
