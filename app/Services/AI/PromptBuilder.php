<?php

namespace App\Services\AI;

use App\Models\PromptTemplateVersion;
use App\Models\UserStory;

class PromptBuilder
{
    /**
     * Build the final LLM prompt using the selected prompt version
     * and the synchronized User Story data.
     */
    public function build(
        UserStory $userStory,
        PromptTemplateVersion $promptVersion
    ): string {
        $userStory->loadMissing('project');

        $replacements = [
            '{{user_story_title}}' => $this->normalize(
                $userStory->subject
            ),

            '{{user_story_description}}' => $this->normalize(
                $userStory->description
            ),

            '{{user_story_status}}' => $this->normalize(
                $userStory->status
            ),

            '{{user_story_sprint}}' => $this->normalize(
                $userStory->sprint
            ),

            '{{project_name}}' => $this->normalize(
                $userStory->project?->name
            ),
        ];

        return strtr(
            $promptVersion->content,
            $replacements
        );
    }

    /**
     * Convert empty User Story values into a clear text value
     * instead of sending blank placeholders to the LLM.
     */
    private function normalize(
        mixed $value
    ): string {
        if (blank($value)) {
            return 'Not provided';
        }

        return trim((string) $value);
    }
}
