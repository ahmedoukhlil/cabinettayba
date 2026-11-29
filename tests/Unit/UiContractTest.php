<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class UiContractTest extends TestCase
{
    public function test_livewire_views_do_not_use_legacy_binding_syntax(): void
    {
        $contents = $this->livewireViewContents();

        $this->assertStringNotContainsString('wire:model.defer', $contents);
        $this->assertStringNotContainsString('wire:model.debounce', $contents);
        $this->assertStringNotContainsString('@this.', $contents);
        $this->assertStringNotContainsString('Livewire.emit', $contents);
        $this->assertStringNotContainsString('dispatchBrowserEvent', $contents);
    }

    public function test_livewire_dialogs_use_the_shared_accessible_modal_component(): void
    {
        $directory = dirname(__DIR__, 2) . '/resources/views/livewire';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                '/class=["\'][^"\']*fixed\s+inset-0[^"\']*(?:z-|bg-black)/',
                $contents,
                "Legacy modal overlay found in {$file->getFilename()}"
            );
        }
    }

    public function test_dashboard_modal_actions_do_not_collide_with_their_state_properties(): void
    {
        $view = file_get_contents(dirname(__DIR__, 2) . '/resources/views/livewire/accueil-patient.blade.php');

        $this->assertStringContainsString('wire:click="openCaisseOperations"', $view);
        $this->assertStringContainsString('wire:click="openStatistiques"', $view);
        $this->assertStringNotContainsString('wire:click="showCaisseOperations"', $view);
        $this->assertStringNotContainsString('wire:click="showStatistiques"', $view);
    }

    public function test_cabinet_settings_are_exposed_as_consistent_modals(): void
    {
        $view = file_get_contents(dirname(__DIR__, 2) . '/resources/views/livewire/accueil-patient.blade.php');

        $this->assertStringContainsString('wire:click="openPaymentMethods"', $view);
        $this->assertStringContainsString('wire:click="openCabinetHeader"', $view);
        $this->assertStringContainsString('<livewire:payment-method-manager', $view);
        $this->assertStringContainsString('<livewire:cabinet-header-manager', $view);
    }

    public function test_pending_requests_badge_is_anchored_to_a_notification_bell(): void
    {
        $view = file_get_contents(dirname(__DIR__, 2) . '/resources/views/livewire/accueil-patient.blade.php');

        $this->assertStringContainsString('notification-bell', $view);
        $this->assertStringContainsString('notification-badge', $view);
        $this->assertStringContainsString('fas fa-bell', $view);
        $this->assertStringNotContainsString('absolute -right-2 -top-2', $view);
    }

    public function test_background_refresh_does_not_flood_livewire_requests(): void
    {
        $dashboard = file_get_contents(dirname(__DIR__, 2) . '/resources/views/livewire/accueil-patient.blade.php');
        $booking = file_get_contents(dirname(__DIR__, 2) . '/resources/views/public/appointments/create.blade.php');

        $this->assertStringContainsString('wire:poll.120s.visible', $dashboard);
        $this->assertStringNotContainsString('wire:poll.15s', $dashboard);
        $this->assertStringNotContainsString('setTimeout(verifyPatient', $booking);
    }

    public function test_escape_only_closes_the_topmost_modal(): void
    {
        $component = file_get_contents(dirname(__DIR__, 2) . '/resources/views/components/modal.blade.php');

        $this->assertStringContainsString("modals[modals.length - 1] === \$el", $component);
        $this->assertStringContainsString('x-ref="close"', $component);
        $this->assertStringNotContainsString('wire:keydown.escape.window', $component);
    }

    public function test_embedded_appointment_workflow_never_loads_the_global_pwa_actions(): void
    {
        $embeddedLayout = file_get_contents(dirname(__DIR__, 2) . '/resources/views/layouts/embedded.blade.php');
        $embeddedIndex = file_get_contents(dirname(__DIR__, 2) . '/resources/views/appointments/requests/embedded.blade.php');
        $show = file_get_contents(dirname(__DIR__, 2) . '/resources/views/appointments/requests/show.blade.php');

        $this->assertStringNotContainsString('data-pwa-notifications', $embeddedLayout);
        $this->assertStringNotContainsString('js/pwa.js', $embeddedLayout);
        $this->assertStringContainsString("@extends('layouts.embedded')", $embeddedIndex);
        $this->assertStringContainsString("@extends(\$embedded ? 'layouts.embedded' : 'layouts.app')", $show);
        $this->assertStringContainsString("['embedded' => 1]", $show);
    }

    public function test_core_staff_lists_offer_mobile_cards_instead_of_table_only_navigation(): void
    {
        $requestList = file_get_contents(dirname(__DIR__, 2) . '/resources/views/appointments/requests/partials/content.blade.php');
        $patientList = file_get_contents(dirname(__DIR__, 2) . '/resources/views/livewire/patient-manager.blade.php');
        $appointmentList = file_get_contents(dirname(__DIR__, 2) . '/resources/views/livewire/rendez-vous-manager.blade.php');

        foreach ([$requestList, $patientList, $appointmentList] as $view) {
            $this->assertStringContainsString('md:hidden', $view);
            $this->assertStringContainsString('md:block', $view);
        }
    }

    public function test_pwa_actions_are_grouped_behind_one_compact_toggle(): void
    {
        $staffLayout = file_get_contents(dirname(__DIR__, 2) . '/resources/views/layouts/app.blade.php');
        $publicLayout = file_get_contents(dirname(__DIR__, 2) . '/resources/views/layouts/public.blade.php');
        $pwaScript = file_get_contents(dirname(__DIR__, 2) . '/public/js/pwa.js');

        foreach ([$staffLayout, $publicLayout] as $layout) {
            $this->assertStringContainsString('data-pwa-actions-toggle', $layout);
            $this->assertStringContainsString('data-pwa-actions-menu', $layout);
        }

        $this->assertStringContainsString("document.querySelector('.modal-overlay')", $pwaScript);
    }

    public function test_existing_push_subscription_is_resynchronized_with_the_tenant_database(): void
    {
        $pwaScript = file_get_contents(dirname(__DIR__, 2) . '/public/js/pwa.js');
        $serviceWorker = file_get_contents(dirname(__DIR__, 2) . '/public/service-worker.js');

        $this->assertStringContainsString('SUBSCRIPTION_SYNC_INTERVAL', $pwaScript);
        $this->assertStringContainsString("request('POST', subscriptionPayload(existing))", $pwaScript);
        $this->assertStringContainsString('subscriptionUsesCurrentKey', $pwaScript);
        $this->assertStringContainsString('replacesEndpoint', $pwaScript);
        $this->assertStringContainsString('cabinet-pwa-v19', $serviceWorker);
        $this->assertStringContainsString("payload.icon || '/branding/logo.svg'", $serviceWorker);
        $this->assertStringContainsString('self.navigator.setAppBadge(payload.badgeCount)', $serviceWorker);
        $this->assertStringContainsString('self.navigator.clearAppBadge()', $serviceWorker);
        $this->assertStringContainsString('vibrate: vibrationPattern', $serviceWorker);
        $this->assertStringContainsString('renotify: payload.renotify === true', $serviceWorker);
    }

    public function test_patient_announcements_are_tenant_scoped_and_open_in_the_public_pwa(): void
    {
        $dashboard = file_get_contents(resource_path('views/livewire/accueil-patient.blade.php'));
        $publicLayout = file_get_contents(resource_path('views/layouts/public.blade.php'));
        $pwaScript = file_get_contents(public_path('js/pwa.js'));
        $pushService = file_get_contents(app_path('Services/WebPushService.php'));

        $this->assertStringContainsString('wire:click="openPatientAnnouncements"', $dashboard);
        $this->assertStringContainsString('<livewire:patient-announcement-manager', $dashboard);
        $this->assertStringContainsString("'announcementUrl'", $publicLayout);
        $this->assertStringContainsString('patient-announcement-modal', $pwaScript);
        $this->assertStringContainsString('cabinet-announcement:dismissed:', $pwaScript);
        $this->assertStringContainsString('announcement.imageUrl', $pwaScript);
        $this->assertStringContainsString('supportedVideoUrl(announcement.videoUrl)', $pwaScript);
        $this->assertStringContainsString('supportedVideoEmbedUrl(announcement.videoEmbedUrl)', $pwaScript);
        $this->assertStringContainsString('www.youtube-nocookie.com', $pwaScript);
        $this->assertStringContainsString('navigator.clearAppBadge()', $pwaScript);
        $announcementMethod = substr($pushService, strpos($pushService, 'public function notifyPatientAnnouncement'));
        $announcementMethod = substr($announcementMethod, 0, strpos($announcementMethod, 'private function patientSubscriptions'));
        $this->assertStringContainsString("whereNull('user_id')", $announcementMethod);
        $this->assertStringNotContainsString("whereNull('public_appointment_request_id')", $announcementMethod);
    }

    public function test_web_push_batch_size_uses_the_supported_version_11_option(): void
    {
        $service = file_get_contents(app_path('Services/WebPushService.php'));

        $this->assertStringContainsString("'batchSize' => 5", $service);
        $this->assertStringNotContainsString("            ], 5);", $service);
    }

    public function test_medical_record_is_mobile_first_and_mounts_the_odontogram(): void
    {
        $dashboard = file_get_contents(resource_path('views/livewire/accueil-patient.blade.php'));
        $patientManager = file_get_contents(resource_path('views/livewire/patient-manager.blade.php'));
        $medicalRecord = file_get_contents(resource_path('views/livewire/medical-record.blade.php'));
        $styles = file_get_contents(resource_path('css/app.css'));
        $javascript = file_get_contents(resource_path('js/odontogram.jsx'));

        $this->assertStringContainsString("setAction('medical')", $dashboard);
        $this->assertStringContainsString('medical-record-dashboard-', $dashboard);
        $this->assertStringContainsString('medical-record-modal', $patientManager);
        $this->assertStringContainsString('data-odontogram', $medicalRecord);
        $this->assertStringContainsString('capture="environment"', $medicalRecord);
        $this->assertStringContainsString('saveMedicalQuestionnaire', $medicalRecord);
        $this->assertStringContainsString('Antécédents et précautions', $medicalRecord);
        $this->assertStringContainsString('height: 100dvh', $styles);
        $this->assertStringContainsString('react-odontogram', $javascript);
        $this->assertStringContainsString('layout="circle"', $javascript);
        $this->assertStringContainsString('medical-tooth-number', $javascript);
    }

    private function livewireViewContents(): string
    {
        $directory = dirname(__DIR__, 2) . '/resources/views/livewire';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        $contents = '';

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $contents .= file_get_contents($file->getPathname());
            }
        }

        return $contents;
    }
}
