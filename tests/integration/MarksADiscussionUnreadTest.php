<?php

/*
 * This file is part of datlechin/flarum-add-like-controls.
 *
 * Copyright (c) 2021 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\AddLikeControls\Tests\integration;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class MarksADiscussionUnreadTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-subscriptions', 'datlechin-add-like-controls');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Read me', 'created_at' => Carbon::now(), 'last_posted_at' => Carbon::now(), 'user_id' => 1, 'first_post_id' => 1, 'comment_count' => 2, 'last_post_number' => 2],
            ],
            Post::class => [
                ['id' => 1, 'number' => 1, 'discussion_id' => 1, 'created_at' => Carbon::now(), 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First</p></t>'],
                ['id' => 2, 'number' => 2, 'discussion_id' => 1, 'created_at' => Carbon::now(), 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>Second</p></t>'],
            ],
        ]);
    }

    #[Test]
    public function a_member_marks_a_read_discussion_unread(): void
    {
        $response = $this->update(['lastReadPostNumber' => 2]);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(2, $this->attributes($response)['lastReadPostNumber']);

        $response = $this->update(['unread' => true]);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(0, $this->attributes($response)['lastReadPostNumber']);
        $this->assertNull($this->attributes($response)['lastReadAt']);

        $state = $this->database()->table('discussion_user')->where('discussion_id', 1)->where('user_id', 2)->first();

        $this->assertSame(0, (int) $state->last_read_post_number);
        $this->assertNull($state->last_read_at);
    }

    #[Test]
    public function marking_unread_keeps_the_subscription(): void
    {
        $this->database()->table('discussion_user')->insert([
            'discussion_id' => 1, 'user_id' => 2, 'last_read_post_number' => 2, 'last_read_at' => Carbon::now(), 'subscription' => 'follow',
        ]);

        $this->update(['unread' => true]);

        $state = $this->database()->table('discussion_user')->where('discussion_id', 1)->where('user_id', 2)->first();

        $this->assertSame(0, (int) $state->last_read_post_number);
        $this->assertSame('follow', $state->subscription);
    }

    #[Test]
    public function false_changes_nothing(): void
    {
        $this->update(['lastReadPostNumber' => 2]);

        $response = $this->update(['unread' => false]);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(2, $this->attributes($response)['lastReadPostNumber']);
    }

    #[Test]
    public function only_the_members_own_state_changes(): void
    {
        $this->database()->table('discussion_user')->insert([
            'discussion_id' => 1, 'user_id' => 1, 'last_read_post_number' => 2, 'last_read_at' => Carbon::now(),
        ]);

        $this->update(['unread' => true]);

        $this->assertSame(2, (int) $this->database()->table('discussion_user')->where('user_id', 1)->value('last_read_post_number'));
    }

    #[Test]
    public function the_attribute_is_not_shown(): void
    {
        $response = $this->send($this->request('GET', '/api/discussions/1', ['authenticatedAs' => 2]));

        $this->assertArrayNotHasKey('unread', $this->attributes($response));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function update(array $attributes): ResponseInterface
    {
        return $this->send($this->request('PATCH', '/api/discussions/1', [
            'authenticatedAs' => 2,
            'json' => [
                'data' => [
                    'type' => 'discussions',
                    'id' => '1',
                    'attributes' => $attributes,
                ],
            ],
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true)['data']['attributes'];
    }
}
