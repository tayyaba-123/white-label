<?php

namespace Tests\Feature\Tenant;

use App\Enums\TenantRole;
use App\Models\Contact;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class ContactsTest extends TestCase
{
    protected Tenant $tenant;

    protected User $admin;

    protected User $alice;

    protected User $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('acme');
        $this->admin = $this->createTenantUser($this->tenant, TenantRole::Admin);
        $this->alice = $this->createTenantUser($this->tenant, TenantRole::User, ['name' => 'Alice']);
        $this->bob = $this->createTenantUser($this->tenant, TenantRole::User, ['name' => 'Bob']);
    }

    protected function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    protected function contact(User $owner, array $attributes = []): Contact
    {
        return $this->tenant->run(fn () => Contact::factory()->create(array_merge(['user_id' => $owner->id], $attributes)));
    }

    public function test_user_creates_a_contact_with_tags(): void
    {
        $this->loginTenantUser($this->tenant, $this->alice);
        $existing = $this->tenant->run(fn () => Tag::create(['name' => 'VIP']));

        $this->post($this->url('/contacts'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@navy.test',
            'phone' => '+1 (555) 010-0000',
            'company' => 'US Navy',
            'tag_ids' => [$existing->id],
            'new_tags' => 'lead, Partner',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $contact = $this->tenant->run(fn () => Contact::with('tags')->where('email', 'grace@navy.test')->first());
        $this->assertSame($this->alice->id, $contact->user_id);
        $this->assertFalse($contact->is_shared);
        $this->assertEqualsCanonicalizing(['VIP', 'lead', 'Partner'], $contact->tags->pluck('name')->all());
    }

    public function test_contact_is_validated(): void
    {
        $this->loginTenantUser($this->tenant, $this->alice);

        $this->post($this->url('/contacts'), ['name' => '', 'email' => 'nope', 'phone' => 'call me'])
            ->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_users_see_only_their_own_and_shared_contacts(): void
    {
        $mine = $this->contact($this->alice, ['name' => 'Alice Private']);
        $shared = $this->contact($this->bob, ['name' => 'Bob Shared', 'is_shared' => true]);
        $private = $this->contact($this->bob, ['name' => 'Bob Private']);

        $this->loginTenantUser($this->tenant, $this->alice);

        $this->get($this->url('/contacts'))
            ->assertOk()
            ->assertSee(['Alice Private', 'Bob Shared'])
            ->assertDontSee('Bob Private');

        $this->get($this->url("/contacts/{$mine->id}"))->assertOk();
        $this->get($this->url("/contacts/{$shared->id}"))->assertOk();
        $this->get($this->url("/contacts/{$private->id}"))->assertForbidden();
        $this->get($this->url("/contacts/{$private->id}/edit"))->assertForbidden();
        $this->put($this->url("/contacts/{$private->id}"), ['name' => 'Hacked'])->assertForbidden();
        $this->delete($this->url("/contacts/{$private->id}"))->assertForbidden();
    }

    public function test_shared_contacts_can_be_edited_but_not_deleted_or_unshared_by_others(): void
    {
        $shared = $this->contact($this->bob, ['name' => 'Bob Shared', 'is_shared' => true]);
        $this->loginTenantUser($this->tenant, $this->alice);

        $this->put($this->url("/contacts/{$shared->id}"), ['name' => 'Renamed by Alice'])->assertRedirect();
        $this->delete($this->url("/contacts/{$shared->id}"))->assertForbidden();

        $fresh = $this->tenant->run(fn () => $shared->fresh());
        $this->assertSame('Renamed by Alice', $fresh->name);
        $this->assertTrue($fresh->is_shared, 'Only the owner may unshare a contact.');
    }

    public function test_tenant_admin_sees_and_manages_all_contacts(): void
    {
        $private = $this->contact($this->bob, ['name' => 'Bob Private']);
        $this->contact($this->alice, ['name' => 'Alice Private']);

        $this->loginTenantUser($this->tenant, $this->admin);

        $this->get($this->url('/contacts'))->assertSee(['Bob Private', 'Alice Private']);
        $this->get($this->url("/contacts/{$private->id}"))->assertOk();
        $this->delete($this->url("/contacts/{$private->id}"))->assertRedirect();
        $this->assertNull($this->tenant->run(fn () => Contact::find($private->id)));
    }

    public function test_search_and_tag_filter(): void
    {
        [$vip, $plain] = $this->tenant->run(function () {
            $tag = Tag::create(['name' => 'VIP']);
            $vip = Contact::factory()->create(['user_id' => $this->alice->id, 'name' => 'Very Important', 'company' => 'Initech']);
            $vip->tags()->attach($tag);
            $plain = Contact::factory()->create(['user_id' => $this->alice->id, 'name' => 'Regular Person', 'company' => 'Globex']);

            return [$tag, $plain];
        });

        $this->loginTenantUser($this->tenant, $this->alice);

        $this->get($this->url('/contacts?search=initech'))->assertSee('Very Important')->assertDontSee('Regular Person');
        $this->get($this->url("/contacts?tag={$vip->id}"))->assertSee('Very Important')->assertDontSee('Regular Person');
        $this->get($this->url('/contacts?scope=mine'))->assertSee(['Very Important', 'Regular Person']);
    }

    public function test_notes_on_contacts(): void
    {
        $shared = $this->contact($this->bob, ['is_shared' => true]);
        $private = $this->contact($this->bob);
        $this->loginTenantUser($this->tenant, $this->alice);

        $this->post($this->url("/contacts/{$shared->id}/notes"), ['body' => 'Called, left a voicemail.'])->assertRedirect();
        $this->post($this->url("/contacts/{$private->id}/notes"), ['body' => 'Sneaky'])->assertForbidden();

        $this->get($this->url("/contacts/{$shared->id}"))->assertSee('Called, left a voicemail.');

        $bobsNote = $this->tenant->run(fn () => Note::create(['contact_id' => $shared->id, 'user_id' => $this->bob->id, 'body' => 'Bob note']));
        $this->delete($this->url("/contacts/{$shared->id}/notes/{$bobsNote->id}"))->assertForbidden();
    }

    public function test_only_admins_rename_or_delete_tags(): void
    {
        $tag = $this->tenant->run(fn () => Tag::create(['name' => 'Old']));

        $this->loginTenantUser($this->tenant, $this->alice);
        $this->get($this->url('/tags'))->assertOk()->assertSee('Old');
        $this->post($this->url('/tags'), ['name' => 'Fresh'])->assertRedirect();
        $this->put($this->url("/tags/{$tag->id}"), ['name' => 'New'])->assertForbidden();
        $this->delete($this->url("/tags/{$tag->id}"))->assertForbidden();
    }
}
