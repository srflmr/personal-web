@extends('layout.admin')

{{-- One form for adding ($project is new) and editing ($project exists). --}}
@section('title', $project->exists ? 'Edit project' : 'New project')

@section('content')
    <x-admin.topbar :section="$project->exists ? 'Portfolio / Projects / Edit' : 'Portfolio'" :title="$project->exists ? $project->title : 'New project'">
        @if ($project->exists)
            <a class="btn btn-outline-dark" href="{{ route('portfolio.show', $project->slug) }}" target="_blank" rel="noopener noreferrer">View on site<i class="bi bi-box-arrow-up-right ms-2" aria-hidden="true"></i><span class="visually-hidden"> (opens in new tab)</span></a>
        @endif
    </x-admin.topbar>

    {{-- multipart/form-data is needed to send the image file. novalidate: the server checks every field and shows all errors at once. --}}
    <form method="POST" action="{{ $project->exists ? route('manage.portfolios.update', $project->id) : route('manage.portfolios.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($project->exists)
            @method('PUT')
        @endif

        <div class="admin-content">
            <x-flash />
            <x-admin.error-summary />

            <div class="row g-3 align-items-start">
                <div class="col-xl-8 d-flex flex-column gap-3">
                    <section class="panel" aria-labelledby="general-heading">
                        <div class="panel-header"><h2 id="general-heading">General</h2></div>
                        <div class="panel-body">
                            <x-form.input name="title" label="Title" :value="$project->title" maxlength="150" required />

                            @if ($project->exists)
                                <div>
                                    <label class="form-label" for="slug">URL</label>
                                    <div class="input-group">
                                        <span class="input-group-text">/portfolio/</span>
                                        <input class="form-control" id="slug" value="{{ $project->slug }}" readonly aria-describedby="slug-help">
                                    </div>
                                    <div class="form-text" id="slug-help">Set from the title when the project was added. It stays the same so shared links keep working.</div>
                                </div>
                            @endif

                            <x-form.textarea name="description" label="Short description" :value="$project->description" rows="2" maxlength="300" help="Shown on cards. Up to 300 characters." required />
                            <x-form.textarea name="body" label="Full description" :value="$project->body" rows="8" maxlength="20000" help="Plain text. A blank line starts a new paragraph. Up to 20,000 characters." required />
                        </div>
                    </section>

                    <section class="panel" aria-labelledby="technologies-heading">
                        <div class="panel-header"><h2 id="technologies-heading">Technologies</h2><a class="small" href="{{ route('manage.technologies.index') }}">Manage list</a></div>
                        <div class="panel-body">
                            {{-- tabindex="-1" lets the error summary link move focus here. --}}
                            <fieldset id="technologies" tabindex="-1" aria-describedby="{{ $errors->has('technologies') || $errors->has('technologies.*') ? 'technologies-error ' : '' }}technologies-help">
                                <legend class="visually-hidden">Technologies used</legend>
                                <div class="check-chips">
                                    @foreach ($technologies as $technology)
                                        <span>
                                            {{-- After a failed save, the boxes show what was sent; otherwise, what is saved. --}}
                                            <input type="checkbox" id="technology-{{ $technology->id }}" name="technologies[]" value="{{ $technology->id }}" @checked(in_array($technology->id, session()->hasOldInput() ? (array) old('technologies', []) : $selectedTechnologies))>
                                            <label for="technology-{{ $technology->id }}">{{ $technology->name }}</label>
                                        </span>
                                    @endforeach
                                </div>
                            </fieldset>
                            @if ($errors->has('technologies') || $errors->has('technologies.*'))
                                <div class="invalid-feedback d-block" id="technologies-error">{{ $errors->first('technologies') ?: $errors->first('technologies.*') }}</div>
                            @endif
                            <div class="form-text" id="technologies-help">Select at least one and up to 20.</div>
                        </div>
                    </section>
                </div>

                <div class="col-xl-4 d-flex flex-column gap-3">
                    <section class="panel" aria-labelledby="image-heading">
                        <div class="panel-header"><h2 id="image-heading">Image</h2></div>
                        <div class="panel-body">
                            @if ($project->image)
                                <div class="image-preview">
                                    <img src="{{ $project->image_url }}" alt="Current project image" width="160" height="90">
                                    <div class="form-check">
                                        <input class="form-check-input" id="remove_image" name="remove_image" type="checkbox" value="1" @checked(old('remove_image'))>
                                        <label class="form-check-label" for="remove_image">Remove current image</label>
                                    </div>
                                </div>
                            @endif

                            <x-form.input
                                type="file"
                                name="image"
                                :label="$project->image ? 'Replace image' : 'Image'"
                                :optional="! $project->image"
                                accept="image/jpeg,image/png,image/webp"
                                :help="'JPG, PNG, or WebP, up to 5 MB and 6000 × 6000 px. Saved as WebP without photo metadata such as location.'.($project->image ? ' Leave empty to keep the current image.' : '')"
                            />
                        </div>
                    </section>

                    <section class="panel" aria-labelledby="details-heading">
                        <div class="panel-header"><h2 id="details-heading">Details</h2></div>
                        <div class="panel-body">
                            <x-form.input type="date" name="published_at" label="Published on" :value="$project->published_at?->toDateString()" :max="today()->toDateString()" help="Today or earlier." required />
                            <x-form.input name="context" label="Context" :value="$project->context" maxlength="50" placeholder="For example: Work tool" optional />
                            <x-form.input type="url" name="repository_url" label="Repository URL" :value="$project->repository_url" maxlength="2048" placeholder="https://" optional />
                            <x-form.input type="url" name="demo_url" label="Demo URL" :value="$project->demo_url" maxlength="2048" placeholder="https://" optional />
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- Stays at the bottom of the screen, so Save is always within reach on a long form. --}}
        <div class="form-actions">
            @if ($project->exists)
                <span class="hint">Last updated <time datetime="{{ $project->updated_at?->toIso8601String() }}">{{ $project->updated_at?->format('j M Y, H:i') }}</time></span>
            @endif
            <a class="btn btn-outline-dark" href="{{ route('manage.portfolios.index') }}">Cancel</a>
            <button class="btn btn-dark" type="submit">{{ $project->exists ? 'Save changes' : 'Add project' }}</button>
        </div>
    </form>
@endsection
