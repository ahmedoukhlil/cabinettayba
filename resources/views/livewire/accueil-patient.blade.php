<div wire:poll.120s.visible="refreshPendingAppointmentRequestsCount" class="mx-auto mt-4 w-full max-w-7xl px-3 sm:px-4 md:mt-8 md:px-6 lg:px-8">
    @php
        $patientData = is_array($selectedPatient) ? $selectedPatient : ($selectedPatient ? $selectedPatient->toArray() : []);
        $patientFirstName = trim($patientData['Prenom'] ?? '');
        $patientLastName = trim($patientData['NomPatient'] ?? $patientData['Nom'] ?? '');
        $patientName = $patientFirstName !== '' && mb_strtolower($patientFirstName) === mb_strtolower($patientLastName)
            ? $patientFirstName
            : trim($patientFirstName . ' ' . $patientLastName);
        $patientId = $patientData['ID'] ?? null;
        $patientAction = [
            'consultation' => ['title' => 'Consultation', 'icon' => 'fa-stethoscope'],
            'reglement' => ['title' => 'Facture / Devis', 'icon' => 'fa-file-invoice-dollar'],
            'rendezvous' => ['title' => 'Rendez-vous', 'icon' => 'fa-calendar-check'],
            'medical' => ['title' => 'Dossier médical', 'icon' => 'fa-notes-medical'],
        ][$action] ?? null;
    @endphp

    <section class="mb-4 flex items-center justify-between gap-4 rounded-xl bg-primary p-4 text-white shadow-lg md:mb-6 md:p-6">
        <div>
            <h1 class="text-xl font-bold leading-tight sm:text-2xl md:text-3xl">{{ $cabinetBrand['name'] }}</h1>
            <p class="mt-1 text-xs text-white/80 sm:text-sm md:text-base">
                {{ is_array(Auth::user()->typeuser) ? (Auth::user()->typeuser['Libelle'] ?? '') : (is_object(Auth::user()->typeuser) ? Auth::user()->typeuser->Libelle : Auth::user()->typeuser) }}
                — <strong>{{ Auth::user()->NomComplet ?? Auth::user()->name ?? '' }}</strong>
            </p>
        </div>
        <i class="fas fa-tooth flex-shrink-0 text-4xl opacity-20 md:text-5xl" aria-hidden="true"></i>
    </section>

    <section class="mb-4 flex flex-col items-stretch gap-3 rounded-xl border border-gray-100 bg-white p-3 shadow-sm md:mb-6 md:p-5 lg:flex-row lg:items-center">
        <div class="w-full lg:flex-1"><livewire:patient-search /></div>
        <div class="grid grid-cols-2 gap-2 lg:flex lg:flex-shrink-0">
            <button wire:click="openGestionPatientsModal" class="btn-secondary min-h-12 justify-center whitespace-nowrap px-3 py-2.5 text-sm">
                <i class="fas fa-users" aria-hidden="true"></i> Liste patients
            </button>
            <button wire:click="showCreateRdv" class="btn-secondary min-h-12 justify-center whitespace-nowrap px-3 py-2.5 text-sm">
                <i class="fas fa-calendar-plus" aria-hidden="true"></i> Gestion RDV
            </button>
        </div>
    </section>

    @if($isDocteurProprietaire || $isDocteur || $isSecretaire)
        <nav class="mb-4 grid grid-cols-2 gap-2 rounded-xl border border-gray-100 bg-white px-3 py-3 shadow-sm sm:flex sm:flex-wrap sm:justify-center" aria-label="Actions principales">
            <button wire:click="togglePatientMenu" @if(!$selectedPatient) disabled title="Sélectionnez d’abord un patient" @endif
                class="nav-button btn-secondary min-h-12 min-w-0 justify-center px-3 py-2.5 text-sm sm:min-w-[9rem] {{ $showPatientMenu ? '!border-primary !bg-primary !text-white' : '' }}">
                <i class="fas fa-user-friends" aria-hidden="true"></i>
                <span>Gestion du patient</span>
                <i class="fas fa-chevron-{{ $showPatientMenu ? 'up' : 'down' }} text-xs opacity-60" aria-hidden="true"></i>
            </button>

            <button type="button" wire:click="openCaisseOperations" class="nav-button btn-secondary min-h-12 min-w-0 justify-center px-3 py-2.5 text-sm sm:min-w-[9rem]">
                <i class="fas fa-cash-register" aria-hidden="true"></i> Caisse Paie
            </button>

            @if($isDocteurProprietaire || $isSecretaire || $isDocteur)
                <button type="button" wire:click="openAppointmentRequests"
                    aria-label="Demandes en ligne{{ $pendingAppointmentRequestsCount > 0 ? ' — ' . $pendingAppointmentRequestsCount . ' en attente' : '' }}"
                    class="nav-button btn-secondary min-h-12 min-w-0 justify-center px-3 py-2.5 text-sm sm:min-w-[9rem] {{ $showAppointmentRequests ? '!border-primary !bg-primary !text-white' : '' }}">
                    <span class="notification-bell" aria-hidden="true">
                        <i class="fas fa-bell"></i>
                        @if($pendingAppointmentRequestsCount > 0)
                            <span class="notification-badge">
                                {{ $pendingAppointmentRequestsCount > 99 ? '99+' : $pendingAppointmentRequestsCount }}
                            </span>
                        @endif
                    </span>
                    <span>Demandes en ligne</span>
                </button>
            @endif

            @if($isDocteurProprietaire)
                <button type="button" wire:click="openStatistiques" class="nav-button btn-secondary min-h-12 min-w-0 justify-center px-3 py-2.5 text-sm sm:min-w-[9rem]">
                    <i class="fas fa-chart-bar" aria-hidden="true"></i> Statistiques
                </button>
            @endif

            <button wire:click="toggleCabinetMenu" class="nav-button btn-secondary min-h-12 min-w-0 justify-center px-3 py-2.5 text-sm sm:min-w-[9rem] {{ $showCabinetMenu ? '!border-primary !bg-primary !text-white' : '' }}">
                <i class="fas fa-cogs" aria-hidden="true"></i>
                <span>Gestion du cabinet</span>
                <i class="fas fa-chevron-{{ $showCabinetMenu ? 'up' : 'down' }} text-xs opacity-60" aria-hidden="true"></i>
            </button>
        </nav>
    @endif

    @if($selectedPatient && $showPatientMenu)
        <section class="patient-submenu show mb-4 flex flex-wrap justify-center gap-2 rounded-xl border border-primary/20 bg-blue-50/60 px-3 py-3" aria-label="Actions du patient sélectionné">
            <button wire:click="setAction('consultation')" class="patient-nav-button nav-button min-w-[9rem] rounded-xl border-2 px-4 py-2.5 text-sm font-semibold">
                <i class="fas fa-stethoscope" aria-hidden="true"></i> Consultation
            </button>
            <button wire:click="setAction('reglement')" class="patient-nav-button nav-button min-w-[9rem] rounded-xl border-2 px-4 py-2.5 text-sm font-semibold">
                <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Facture / Devis
            </button>
            <button wire:click="setAction('rendezvous')" class="patient-nav-button nav-button min-w-[9rem] rounded-xl border-2 px-4 py-2.5 text-sm font-semibold">
                <i class="fas fa-calendar-check" aria-hidden="true"></i> Rendez-vous
            </button>
            <button wire:click="setAction('medical')" class="patient-nav-button nav-button min-w-[9rem] rounded-xl border-2 px-4 py-2.5 text-sm font-semibold">
                <i class="fas fa-notes-medical" aria-hidden="true"></i> Dossier médical
            </button>
        </section>
    @endif

    @if($showCabinetMenu)
        <section class="mb-4 flex flex-wrap justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-3" aria-label="Gestion du cabinet">
            <button wire:click="ouvrirAssureurModal" class="nav-button btn-secondary min-w-[9rem] justify-center px-4 py-2.5 text-sm">
                <i class="fas fa-shield-alt" aria-hidden="true"></i> Assurances
            </button>
            <button wire:click="ouvrirListeActesModal" class="nav-button btn-secondary min-w-[9rem] justify-center px-4 py-2.5 text-sm">
                <i class="fas fa-list-alt" aria-hidden="true"></i> Actes / Soins
            </button>
            @if($isDocteurProprietaire)
                <button wire:click="openUsersModal" class="nav-button btn-secondary min-w-[9rem] justify-center px-4 py-2.5 text-sm">
                    <i class="fas fa-users-cog" aria-hidden="true"></i> Utilisateurs
                </button>
                <button wire:click="openPaymentMethods" class="nav-button btn-secondary min-w-[9rem] justify-center px-4 py-2.5 text-sm">
                    <i class="fas fa-credit-card" aria-hidden="true"></i> Modes de paiement
                </button>
                <button wire:click="openCabinetHeader" class="nav-button btn-secondary min-w-[9rem] justify-center px-4 py-2.5 text-sm">
                    <i class="fas fa-heading" aria-hidden="true"></i> En-tête du cabinet
                </button>
                <button wire:click="openPatientAnnouncements" class="nav-button btn-secondary min-w-[9rem] justify-center px-4 py-2.5 text-sm">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i> Notifications patients
                </button>
            @endif
        </section>
    @endif

    @if($patientAction && $selectedPatient)
        <x-modal
            id="patient-action"
            :title="$patientAction['title']"
            :subtitle="$patientName"
            :icon="$patientAction['icon']"
            close="clearAction"
            :max-width="$action === 'medical' ? 'max-w-7xl' : 'max-w-5xl'"
            :body-class="$action === 'medical' ? 'modal-body !p-0' : 'modal-body'"
            class="{{ $action === 'medical' ? 'medical-record-modal' : '' }}"
        >
            @if($action === 'consultation')
                <livewire:consultation-form :patient="$selectedPatient" wire:key="consultation-modal-{{ $patientId }}" />
            @elseif($action === 'reglement')
                <livewire:reglement-facture :selectedPatient="$selectedPatient" wire:key="reglement-modal-{{ $patientId }}" />
            @elseif($action === 'rendezvous')
                <livewire:create-rendez-vous :patient="$selectedPatient" wire:key="rdv-modal-{{ $patientId }}" />
            @else
                <div class="h-[calc(100dvh-8rem)] min-h-[34rem] sm:h-[82dvh]">
                    <livewire:medical-record :patient-id="$patientId" wire:key="medical-record-dashboard-{{ $patientId }}" />
                </div>
            @endif
        </x-modal>
    @endif

    @if($showCaisseOperations)
        <x-modal id="cash" title="Caisse Paie" subtitle="Opérations et situation journalière" icon="fa-cash-register" close="closeCaisseOperations" max-width="max-w-6xl" body-class="modal-body !p-0">
            <livewire:caisse-operations-manager wire:key="caisse-operations" />
        </x-modal>
    @endif

    @if($showAppointmentRequests)
        <x-modal id="appointment-requests" title="Demandes en ligne" subtitle="Validation des rendez-vous demandés depuis l’interface publique" icon="fa-calendar-check" close="closeAppointmentRequests" max-width="max-w-7xl" body-class="modal-body !p-0 relative">
            <div x-data="{ loaded: false }">
                <div x-show="!loaded" class="absolute inset-0 z-10 flex items-center justify-center bg-white">
                    <span class="spinner spinner-dark" aria-hidden="true"></span>
                    <span class="ml-3 text-sm font-medium text-gray-600">Chargement des demandes…</span>
                </div>
                <iframe
                    src="{{ route('appointment-requests.index', ['embedded' => 1]) }}"
                    title="Demandes de rendez-vous en ligne"
                    class="h-[76vh] w-full border-0 bg-gray-50"
                    @load="loaded = true">
                </iframe>
            </div>
        </x-modal>
    @endif

    @if($showCreateRdvModal)
        <x-modal id="rdv" title="Gestion des rendez-vous" icon="fa-calendar-plus" close="closeCreateRdvModal" max-width="max-w-6xl">
            <livewire:create-rendez-vous wire:key="create-rdv-global" />
        </x-modal>
    @endif

    @if($showGestionPatientsModal)
        <x-modal id="patients" title="Liste des patients" icon="fa-users" close="closeGestionPatientsModal" max-width="max-w-7xl">
            <livewire:patient-manager />
        </x-modal>
    @endif

    @if($showAssureurModal)
        <x-modal id="insurance" title="Assurances" icon="fa-shield-alt" close="fermerAssureurModal" max-width="max-w-3xl">
            <livewire:assureur-manager wire:key="assureur-manager-modal" />
        </x-modal>
    @endif

    @if($showListeActesModal)
        <x-modal id="acts" title="Actes / Soins" icon="fa-list-alt" close="fermerListeActesModal" max-width="max-w-7xl">
            <livewire:acte-manager wire:key="acte-manager" />
        </x-modal>
    @endif

    @if($showUsersModal)
        <x-modal id="users" title="Utilisateurs" icon="fa-users-cog" close="closeUsersModal" max-width="max-w-5xl">
            <livewire:user-manager />
        </x-modal>
    @endif

    @if($isDocteurProprietaire && $showPaymentMethods)
        <x-modal id="payment-methods" title="Modes de paiement" subtitle="Moyens proposés lors des consultations et règlements" icon="fa-credit-card" close="closePaymentMethods" max-width="max-w-4xl" body-class="modal-body !p-0">
            <livewire:payment-method-manager wire:key="payment-method-manager" />
        </x-modal>
    @endif

    @if($isDocteurProprietaire && $showCabinetHeader)
        <x-modal id="cabinet-header" title="En-tête du cabinet" subtitle="Logo, identité et coordonnées publiques" icon="fa-heading" close="closeCabinetHeader" max-width="max-w-5xl" body-class="modal-body !p-0">
            <livewire:cabinet-header-manager wire:key="cabinet-header-manager" />
        </x-modal>
    @endif

    @if($isDocteurProprietaire && $showPatientAnnouncements)
        <x-modal id="patient-announcements" title="Notifications patients" subtitle="Messages envoyés aux patients ayant installé l’application" icon="fa-paper-plane" close="closePatientAnnouncements" max-width="max-w-5xl" body-class="modal-body !p-0">
            <livewire:patient-announcement-manager wire:key="patient-announcement-manager" />
        </x-modal>
    @endif

    @if($isDocteurProprietaire && $showStatistiques)
        <x-modal id="stats" title="Statistiques" icon="fa-chart-bar" close="closeStatistiques" max-width="max-w-7xl">
            <livewire:statistiques-manager wire:key="statistiques-manager" />
        </x-modal>
    @endif

    @if($selectedPatient)
        <livewire:historique-paiement wire:key="historique-paiement-{{ $patientId }}" lazy />
    @endif
</div>
