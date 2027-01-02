{{--
    Pile de toasts : erreurs d'opération et réussites. Un toast d'erreur peut porter un bouton
    (libelle + url) pour aller corriger. Écoute l'événement Livewire « toast ».

    La pile globale relaie les messages au panneau actif, dans sa zone de défilement.
--}}
@props(['local' => false])
<div data-toasts
     wire:ignore
     x-data="toasts"
     @if ($local)
         data-toasts-panneau tabindex="-1" x-on:message-local="ajouter($event)"
         x-on:effacer-message="items = []"
         x-show="items.length" x-cloak class="mb-4 scroll-mt-4"
     @else
         x-on:toast.window="ajouter($event)"
         class="pointer-events-none fixed inset-x-4 bottom-4 z-30 flex max-h-[50dvh] flex-col items-stretch gap-3 overflow-y-auto sm:inset-x-auto sm:right-6 sm:bottom-6 sm:w-96"
     @endif>
    <template x-for="toast in items" :key="toast.id">
        <div @class(['pointer-events-auto shrink-0 rounded-lg border bg-surface p-4', 'shadow-flotte' => ! $local])
             :class="toast.etat === 'danger' ? 'border-danger/30' : 'border-succes/30'"
             :role="toast.etat === 'danger' ? 'alert' : 'status'">
            <div class="flex items-start gap-3">
                <span class="mt-0.5" :class="toast.etat === 'danger' ? 'text-danger' : 'text-succes'">
                    <template x-if="toast.etat === 'danger'">
                        <x-ui.icon nom="alert" />
                    </template>
                    <template x-if="toast.etat === 'succes'">
                        <x-ui.icon nom="check-circle" />
                    </template>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm wrap-anywhere text-text" x-text="toast.message"></p>
                    <div class="mt-3 flex flex-wrap items-center gap-2" x-show="toast.action">
                        <a :href="toast.action?.url"
                           class="inline-flex h-8 items-center justify-center rounded-md bg-brand-600 px-3 text-[13px] font-semibold text-white hover:bg-brand-700 hover:text-white"
                           x-text="toast.action?.libelle"></a>
                    </div>
                </div>
                <button type="button"
                        class="flex size-8 shrink-0 items-center justify-center rounded-md text-text-muted hover:bg-surface-muted"
                        @click="retirer(toast.id)"
                        aria-label="Fermer le message">
                    <x-ui.icon nom="x" />
                </button>
            </div>
        </div>
    </template>
</div>
