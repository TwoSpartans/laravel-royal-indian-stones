<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\ResponsivePicture;
use App\Support\ServedUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private ResponsivePicture $pictures, private ServedUpload $uploads) {}

    public function index(): View
    {
        return view('admin.projects.index', [
            'projects' => Project::query()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.projects.form', ['project' => new Project]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = $this->save($request, new Project);

        return redirect()->route('admin.projects.edit', $project)->with('status', 'Photo saved.');
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', ['project' => $project]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->save($request, $project);

        return redirect()->route('admin.projects.edit', $project)->with('status', 'Photo updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $image = (string) $project->image;
        $project->delete();
        $this->forgetPhoto($image);

        return redirect()->route('admin.projects.index')->with('status', 'Photo deleted.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:projects,id'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $projects = Project::query()->orderBy('position')->orderBy('id')->get()->all();
        $from = array_search((int) $data['id'], array_map(fn (Project $project): int => $project->id, $projects), true);
        $to = $data['direction'] === 'up' ? $from - 1 : $from + 1;
        if (! isset($projects[$to])) {
            return back();
        }
        [$projects[$from], $projects[$to]] = [$projects[$to], $projects[$from]];

        DB::transaction(function () use ($projects): void {
            foreach ($projects as $position => $project) {
                $project->update(['position' => $position]);
            }
        });

        return back()->with('status', 'Order saved.');
    }

    private function save(Request $request, Project $project): Project
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['required', 'string', 'max:255'],
            'alt' => ['required', 'string', 'max:255'],
            'photo' => [Rule::requiredIf(blank($project->image)), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
            'is_client_project' => ['nullable', 'boolean'],
            'client_permission_received' => [Rule::when($request->boolean('is_published') && $request->boolean('is_client_project'), ['accepted'], ['nullable', 'boolean'])],
            'stone' => ['nullable', 'string', 'max:120'],
            'finish' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:60'],
            'country' => ['nullable', 'string', 'max:80'],
            'year' => ['nullable', 'digits:4'],
        ], [
            'client_permission_received.accepted' => 'A client project can be shown only after the client gave permission. Tick this box, or do not show the photo.',
        ]);

        $previous = (string) $project->image;
        $project->fill([
            ...collect($data)->except('photo')->all(),
            'is_published' => $request->boolean('is_published'),
            'is_client_project' => $request->boolean('is_client_project'),
            'client_permission_received' => $request->boolean('client_permission_received'),
            'position' => $project->exists ? $project->position : (int) Project::query()->max('position') + 1,
        ]);

        $photo = $request->file('photo');
        if ($photo instanceof UploadedFile) {
            $project->fill([...$this->storePhoto($project, $photo), 'lightbox' => null, 'srcset' => null]);
        }
        $project->save();

        if ($previous !== (string) $project->image) {
            $this->forgetPhoto($previous);
        }

        return $project;
    }

    /**
     * The file is named after the title. A client project is named after its stone, so the address never names the client.
     *
     * @return array{image: string, width: int|null, height: int|null}
     */
    private function storePhoto(Project $project, UploadedFile $photo): array
    {
        $extension = $photo->extension() === 'jpeg' ? 'jpg' : $photo->extension();
        $name = Str::slug((string) ($project->is_client_project ? $project->stone : $project->title)) ?: 'natural-stone';
        $path = $this->uploads->store($photo, 'projects', $name.'-'.Str::lower(Str::random(8)).'.'.$extension);
        $this->pictures->ensure($path);
        $size = @getimagesize((string) $this->uploads->absolute($path)) ?: [null, null];

        return ['image' => $path, 'width' => $size[0], 'height' => $size[1]];
    }

    private function forgetPhoto(string $path): void
    {
        if (Project::query()->where('image', $path)->orWhere('lightbox', $path)->doesntExist()) {
            $this->uploads->delete($path);
        }
    }
}
