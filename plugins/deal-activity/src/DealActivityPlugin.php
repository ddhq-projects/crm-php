<?php

declare(strict_types=1);

namespace DealActivity;

use App\Enums\CaseStatus;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use App\Plugins\Plugin;
use App\Plugins\PluginContext;
use App\Support\CaseTerminology;
use DealActivity\Filament\ActivityPage;
use DealActivity\Filament\RecentActivityWidget;
use DealActivity\Models\Activity;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

final class DealActivityPlugin implements Plugin
{
    public function register(PluginContext $context): void
    {
        $context->listen('customer.created', function (Customer $customer): void {
            $this->log('customer.created', 'customer', $customer->id, 'Added customer "'.$customer->name.'"');
        });

        $context->listen('contact.created', function (Contact $contact): void {
            $this->log('contact.created', 'contact', $contact->id, 'Added contact "'.$contact->name.'"');
        });

        $context->listen('user.created', function (User $user): void {
            $this->log('user.created', 'user', $user->id, 'Added user "'.$user->name.'"');
        });

        $context->listen('case.created', function (CrmCase $case): void {
            $this->log('case.created', 'case', $case->id, 'Created '.$case->kind->value.' "'.$case->title.'"');
        });

        $context->listen('case.status_changed', function (CrmCase $case, string $from, string $to): void {
            $message = CaseTerminology::singular().' "'.$case->title.'": '.$this->statusLabel($from).' → '.$this->statusLabel($to);

            $this->log('case.status_changed', 'case', $case->id, $message);
        }, 20);

        $context->listen('case.deleted', function (CrmCase $case): void {
            $this->log('case.deleted', 'case', $case->id, 'Deleted '.CaseTerminology::lowerSingular().' "'.$case->title.'"');
        });

        $context->viewNamespace('deal-activity', dirname(__DIR__).'/views');

        $context->page(ActivityPage::class);
        $context->widget(RecentActivityWidget::class);
    }

    public function activate(): void
    {
        if (! Schema::hasTable('deal_activity')) {
            Schema::create('deal_activity', function (Blueprint $table): void {
                $table->id();
                $table->string('event');
                $table->string('entity_type');
                $table->integer('entity_id');
                $table->text('message');
                $table->timestamp('created_at')->index();
            });
        }
    }

    public function deactivate(): void
    {
        // Log data is kept and becomes available again when re-enabled.
    }

    private function log(string $event, string $entityType, int $entityId, string $message): void
    {
        if (! Schema::hasTable('deal_activity')) {
            return;
        }

        Activity::query()->create([
            'event' => $event,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'message' => $message,
            'created_at' => now(),
        ]);
    }

    private function statusLabel(string $status): string
    {
        return CaseStatus::tryFrom($status)?->getLabel() ?? $status;
    }
}
