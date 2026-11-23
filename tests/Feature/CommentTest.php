<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CrmCase;
use App\Models\User;
use App\Support\StaffMentionResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Relaticle\Comments\CommentsConfig;
use Relaticle\Comments\Models\Comment;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private function author(string $name = 'Jane'): User
    {
        return User::factory()->create(['name' => $name]);
    }

    public function test_staff_writes_a_comment_with_a_mention_and_a_reaction(): void
    {
        $case = CrmCase::factory()->create();
        $author = $this->author('Jane');

        Livewire::actingAs($author)
            ->test('comments', ['model' => $case])
            ->set('commentData.body', 'Ping @Jane about this')
            ->call('addComment');

        $comment = $case->comments()->firstOrFail();
        $this->assertStringContainsString('Ping', $comment->body);
        $this->assertDatabaseHas('comment_mentions', [
            'comment_id' => $comment->id,
            'commenter_id' => $author->id,
        ]);

        Livewire::actingAs($author)
            ->test('reactions', ['comment' => $comment])
            ->call('toggleReaction', 'thumbs_up');

        $this->assertDatabaseHas('comment_reactions', [
            'comment_id' => $comment->id,
            'commenter_id' => $author->id,
            'reaction' => 'thumbs_up',
        ]);

        Livewire::actingAs($author)
            ->test('comment-item', ['comment' => $comment])
            ->call('startReply')
            ->set('replyData.body', 'Thanks, will do')
            ->call('addReply');

        $this->assertDatabaseHas('comments', [
            'commentable_id' => $case->id,
            'parent_id' => $comment->id,
        ]);
        $this->assertStringContainsString('Thanks, will do', (string) $case->comments()->whereNotNull('parent_id')->value('body'));

        $this->assertSame(2, $case->commentCount());
    }

    public function test_the_author_edits_the_comment_and_another_user_cannot(): void
    {
        $case = CrmCase::factory()->create();
        $author = $this->author();
        $other = $this->author('John');
        $comment = $case->comments()->create([
            'body' => 'First version',
            'commenter_id' => $author->getKey(),
            'commenter_type' => $author->getMorphClass(),
        ]);

        Livewire::actingAs($author)
            ->test('comment-item', ['comment' => $comment])
            ->call('startEdit')
            ->set('editData.body', 'Second version')
            ->call('saveEdit');

        $this->assertStringContainsString('Second version', $comment->refresh()->body);

        Livewire::actingAs($other)
            ->test('comment-item', ['comment' => $comment])
            ->call('startEdit');

        $this->assertStringContainsString('Second version', $comment->refresh()->body);
        $this->assertTrue(Gate::forUser($other)->denies('update', $comment));
    }

    public function test_an_administrator_moderates_any_comment(): void
    {
        $case = CrmCase::factory()->create();
        $author = $this->author();
        $admin = User::factory()->admin()->create();
        $comment = $case->comments()->create([
            'body' => 'Rude message',
            'commenter_id' => $author->getKey(),
            'commenter_type' => $author->getMorphClass(),
        ]);

        Livewire::actingAs($admin)
            ->test('comment-item', ['comment' => $comment])
            ->call('startEdit')
            ->set('editData.body', 'Edited by an administrator')
            ->call('saveEdit');

        $this->assertStringContainsString('Edited by an administrator', $comment->refresh()->body);

        Livewire::actingAs($admin)
            ->test('comment-item', ['comment' => $comment])
            ->call('deleteComment');

        $this->assertSoftDeleted('comments', ['id' => $comment->id]);
    }

    public function test_a_regular_user_cannot_delete_someone_elses_comment(): void
    {
        $case = CrmCase::factory()->create();
        $author = $this->author();
        $other = $this->author('John');
        $comment = $case->comments()->create([
            'body' => 'Mine',
            'commenter_id' => $author->getKey(),
            'commenter_type' => $author->getMorphClass(),
        ]);

        Livewire::actingAs($other)
            ->test('comment-item', ['comment' => $comment])
            ->call('deleteComment');

        $this->assertFalse($comment->refresh()->trashed());
        $this->assertTrue(Gate::forUser($other)->denies('delete', $comment));
    }

    public function test_mentions_never_reach_clients_inactive_or_passwordless_users(): void
    {
        $staff = User::factory()->create(['name' => 'Jane Staff']);
        $client = User::factory()->client()->create(['name' => 'Jane Client']);
        $inactive = User::factory()->inactive()->create(['name' => 'Jane Inactive']);
        $passwordless = User::factory()->withoutPassword()->create(['name' => 'Jane Passwordless']);

        $resolver = new StaffMentionResolver;

        $names = $resolver->search('Jane')->pluck('name')->all();

        $this->assertSame([$staff->name], $names);

        $resolved = $resolver->resolveByNames(['Jane Staff', 'Jane Client', 'Jane Inactive', 'Jane Passwordless']);

        $this->assertSame([$staff->id], $resolved->pluck('id')->all());
        $this->assertNotContains($client->id, $resolved->pluck('id')->all());
        $this->assertNotContains($inactive->id, $resolved->pluck('id')->all());
        $this->assertNotContains($passwordless->id, $resolved->pluck('id')->all());
    }

    public function test_attachments_and_notifications_are_off(): void
    {
        $this->assertFalse(CommentsConfig::areAttachmentsEnabled());
        $this->assertFalse(CommentsConfig::areNotificationsEnabled());
    }

    public function test_deleting_a_case_removes_only_its_comments(): void
    {
        $case = CrmCase::factory()->create();
        $otherCase = CrmCase::factory()->create();
        $author = $this->author();

        $own = $case->comments()->create([
            'body' => 'On the deleted record',
            'commenter_id' => $author->getKey(),
            'commenter_type' => $author->getMorphClass(),
        ]);
        $kept = $otherCase->comments()->create([
            'body' => 'On the survived record',
            'commenter_id' => $author->getKey(),
            'commenter_type' => $author->getMorphClass(),
        ]);

        $case->delete();

        $this->assertDatabaseMissing('comments', ['id' => $own->id]);
        $this->assertDatabaseHas('comments', ['id' => $kept->id]);
        $this->assertSame(1, Comment::query()->count());
    }
}
