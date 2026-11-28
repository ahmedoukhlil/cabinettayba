<div class="space-y-5 bg-slate-50 p-4 sm:p-6">
    @if(session()->has('announcement-message'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" role="status">
            {{ session('announcement-message') }}
        </div>
    @endif

    <section class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4 sm:col-span-2">
            <h3 class="font-bold text-slate-900">Nouvelle annonce</h3>
            <p class="mt-1 text-sm text-slate-500">Le message sera envoyé aux appareils patients déjà abonnés aux notifications de ce cabinet, y compris ceux inscrits depuis le suivi d’un rendez-vous.</p>
        </div>
        <div class="rounded-xl bg-primary p-4 text-white">
            <p class="text-xs font-semibold uppercase text-white/75">Appareils abonnés</p>
            <p class="mt-1 text-3xl font-bold">{{ $subscriberCount }}</p>
        </div>
    </section>

    <form wire:submit="sendAnnouncement" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <label class="block text-sm font-bold text-slate-800">Titre</label>
        <input type="text" wire:model="title" maxlength="150" class="form-input mt-1" placeholder="Ex. Horaires exceptionnels">
        @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <label class="mt-4 block text-sm font-bold text-slate-800">Message</label>
        <textarea wire:model="body" maxlength="1500" rows="5" class="form-textarea mt-1" placeholder="Rédigez le contenu qui apparaîtra dans la notification et dans la modale."></textarea>
        @error('body')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-bold text-slate-800">Image facultative</label>
                <label class="mt-1 flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-sm font-semibold text-primary hover:bg-blue-50">
                    <i class="fas fa-image" aria-hidden="true"></i>
                    <span>{{ $image ? $image->getClientOriginalName() : 'Choisir une image' }}</span>
                    <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <p class="mt-1 text-xs text-slate-500">JPG, PNG ou WebP — 4 Mo maximum.</p>
                @error('image')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-800">Lien vidéo facultatif</label>
                <input type="url" wire:model="videoUrl" maxlength="2048" class="form-input mt-1 min-h-14" placeholder="https://youtube.com/…">
                <p class="mt-1 text-xs text-slate-500">YouTube, Facebook ou TikTok.</p>
                @error('videoUrl')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <label class="mt-4 block text-sm font-bold text-slate-800">Visible jusqu’au</label>
        <input type="datetime-local" wire:model="expiresAt" class="form-input mt-1">
        @error('expiresAt')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <button type="submit" class="btn-primary mt-5 min-h-12 w-full justify-center" wire:loading.attr="disabled" wire:target="sendAnnouncement">
            <span wire:loading.remove wire:target="sendAnnouncement"><i class="fas fa-paper-plane" aria-hidden="true"></i> Publier et envoyer</span>
            <span wire:loading wire:target="sendAnnouncement">Envoi en cours…</span>
        </button>
    </form>

    <section>
        <h3 class="mb-3 font-bold text-slate-900">Annonces récentes</h3>
        <div class="space-y-3">
            @forelse($announcements as $announcement)
                @php($active = !$announcement->expires_at || $announcement->expires_at->isFuture())
                <article class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="font-bold text-slate-900">{{ $announcement->title }}</h4>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $announcement->body }}</p>
                            @if($announcement->image_url)
                                <img src="{{ $announcement->image_url }}" alt="" class="mt-3 max-h-44 rounded-lg border border-slate-200 object-cover">
                            @endif
                            @if($announcement->video_url)
                                @if($announcement->video_embed_url)
                                    <div class="mt-3 aspect-video w-full max-w-xl overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                        <iframe
                                            src="{{ $announcement->video_embed_url }}"
                                            title="Aperçu vidéo — {{ $announcement->title }}"
                                            class="h-full w-full border-0"
                                            loading="lazy"
                                            referrerpolicy="strict-origin-when-cross-origin"
                                            allow="accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen"
                                            allowfullscreen></iframe>
                                    </div>
                                @endif
                                <a href="{{ $announcement->video_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex min-h-10 items-center gap-2 rounded-lg border border-primary px-3 py-2 text-sm font-bold text-primary">
                                    <i class="fas fa-play" aria-hidden="true"></i> Voir la vidéo
                                </a>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $active ? 'Active' : 'Terminée' }}
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <span>{{ $announcement->published_at->format('d/m/Y H:i') }}</span>
                        <span>{{ $announcement->success_count }} reçu(s)</span>
                        @if($announcement->failed_count)<span class="text-red-600">{{ $announcement->failed_count }} échec(s)</span>@endif
                        @if($active)
                            <button type="button" wire:click="expireAnnouncement({{ $announcement->id }})" wire:confirm="Retirer cette annonce de l’application patient ?" class="ml-auto min-h-10 font-bold text-red-700">Retirer</button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Aucune annonce envoyée.</div>
            @endforelse
        </div>
    </section>
</div>
