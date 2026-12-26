<?php

namespace App\Services;

use App\Models\Project;

/**
 * Gives the first application photos plain titles, captions and descriptions, without client, school or country names.
 *
 * @phpstan-import-type Correction from AuditTextCorrections
 */
class ApplicationPhotoText extends AuditTextCorrections
{
    private const FOLDER = 'assets/img/projects/';

    /**
     * New values by the file each photo opens. "lightbox" is the renamed file, whose old address redirects.
     *
     * @var array<string, array<string, string|bool>>
     */
    private const PHOTOS = [
        'black-granite-wall-cladding-slabs-design-cnc-work.jpg' => [
            'title' => 'Black granite wall',
            'caption' => 'Black granite, CNC carved, interior wall cladding',
            'alt' => 'Living room wall in black granite, carved with a bamboo pattern',
        ],
        'dholpur-beige-sandstone-wall-cladding-building-project.jpg' => [
            'title' => 'Dholpur beige building',
            'caption' => 'Dholpur beige sandstone, exterior wall cladding',
            'alt' => 'Street front of a building clad in beige sandstone slabs',
        ],
        'jaisalmer-yellow-limestone-bush-hammer-finish-wall-cladding-project.jpg' => [
            'title' => 'Jaisalmer yellow entrance',
            'caption' => 'Jaisalmer yellow limestone, bush hammered, exterior wall cladding',
            'alt' => 'Arched entrance and outside walls clad in textured yellow limestone',
        ],
        'jaisalmer-yellow-limestone-installation-in-iran-scahool-project.jpg' => [
            'title' => 'Jaisalmer yellow cladding',
            'caption' => 'Jaisalmer yellow limestone, cut to size, exterior wall cladding',
            'alt' => 'Two workers on scaffolding beside yellow limestone cladding above a wide entrance',
            'lightbox' => self::FOLDER.'jaisalmer-yellow-limestone-exterior-wall-cladding.jpg',
        ],
    ];

    /**
     * Photos that may show another stone than the one they name. They stay hidden until the stone is confirmed.
     *
     * @var list<string>
     */
    private const DOUBTFUL = [
        'jodhpur-pink-sandstone-wall-cladding-building-construction-project.jpg',
        'jodhpur-beige-sandstone-building-project-uses.jpg',
    ];

    /**
     * @return list<Correction>
     */
    public function find(): array
    {
        $this->unresolved = [];
        $found = [];

        foreach (self::PHOTOS as $file => $values) {
            $project = $this->photo([self::FOLDER.$file, $values['lightbox'] ?? self::FOLDER.$file]);
            if (! $project instanceof Project) {
                $this->unresolved[] = 'There is no application photo that opens '.$file;

                continue;
            }
            foreach ($values as $field => $new) {
                if ($project->{$field} !== $new) {
                    $found[] = $this->change($project, $field, $new);
                }
            }
        }

        foreach (self::DOUBTFUL as $file) {
            $project = $this->photo([self::FOLDER.$file]);
            if ($project instanceof Project && $project->is_published) {
                $found[] = $this->change($project, 'is_published', false);
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $files
     */
    private function photo(array $files): ?Project
    {
        return Project::query()->whereIn('lightbox', $files)->first();
    }

    /**
     * @return Correction
     */
    private function change(Project $project, string $field, string|bool $new): array
    {
        $old = $project->{$field};
        $words = fn (mixed $value): string => match ($value) {
            true => 'shown on the website',
            false => 'hidden until the stone is confirmed',
            default => (string) $value,
        };

        return [
            'model' => Project::class,
            'id' => (int) $project->getKey(),
            'field' => $field,
            'label' => $this->label($project, $field),
            'old' => $old,
            'new' => $new,
            'parts' => [['old' => $words($old), 'new' => $words($new)]],
        ];
    }
}
