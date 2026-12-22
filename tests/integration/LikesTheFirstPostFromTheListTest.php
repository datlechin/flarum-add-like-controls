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

class LikesTheFirstPostFromTheListTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-likes', 'datlechin-add-like-controls');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'author', 'email' => 'author@machine.local', 'is_email_confirmed' => 1],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'By someone else', 'created_at' => Carbon::now(), 'last_posted_at' => Carbon::now(), 'user_id' => 3, 'first_post_id' => 1, 'comment_count' => 1, 'last_post_number' => 1],
                ['id' => 2, 'title' => 'By the member', 'created_at' => Carbon::now(), 'last_posted_at' => Carbon::now(), 'user_id' => 2, 'first_post_id' => 2, 'comment_count' => 1, 'last_post_number' => 1],
            ],
            Post::class => [
                ['id' => 1, 'number' => 1, 'discussion_id' => 1, 'created_at' => Carbon::now(), 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>First</p></t>'],
                ['id' => 2, 'number' => 1, 'discussion_id' => 2, 'created_at' => Carbon::now(), 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>Mine</p></t>'],
            ],
        ]);
    }

    #[Test]
    public function a_member_likes_and_unlikes_the_first_post_from_the_list(): void
    {
        $this->assertSame(['canLikeFirstPost' => true, 'isFirstPostLiked' => false], $this->listed(1));

        $response = $this->like(1, true);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertTrue($this->attributes($response)['isFirstPostLiked']);
        $this->assertTrue($this->likes(1));
        $this->assertSame(['canLikeFirstPost' => true, 'isFirstPostLiked' => true], $this->listed(1));

        $response = $this->like(1, false);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertFalse($this->attributes($response)['isFirstPostLiked']);
        $this->assertFalse($this->likes(1));
    }

    #[Test]
    public function the_author_is_notified_as_for_any_like(): void
    {
        $this->like(1, true);

        $this->assertSame(1, $this->database()->table('notifications')
            ->where('type', 'postLiked')
            ->where('user_id', 3)
            ->where('from_user_id', 2)
            ->where('subject_id', 1)
            ->count());
    }

    #[Test]
    public function a_member_without_the_like_permission_cannot_like(): void
    {
        $this->database()->table('group_permission')->where('permission', 'discussion.likePosts')->delete();

        $this->assertFalse($this->listed(1)['canLikeFirstPost']);

        $response = $this->like(1, true);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertFalse($this->likes(1));
    }

    #[Test]
    public function the_like_own_post_setting_applies(): void
    {
        $this->setting('flarum-likes.like_own_post', false);

        $this->assertFalse($this->listed(2)['canLikeFirstPost']);
        $this->assertTrue($this->listed(1)['canLikeFirstPost']);
        $this->assertSame(403, $this->like(2, true)->getStatusCode());
    }

    #[Test]
    public function the_list_shows_only_the_members_own_like(): void
    {
        $this->likeThePost(3);

        $this->assertFalse($this->listed(1)['isFirstPostLiked']);
    }

    #[Test]
    public function the_list_shows_a_like_made_on_the_post(): void
    {
        $this->likeThePost(2);

        $this->assertTrue($this->listed(1)['isFirstPostLiked']);
    }

    #[Test]
    public function guests_get_neither_attribute(): void
    {
        $attributes = $this->listedAs(null)[1];

        $this->assertArrayNotHasKey('canLikeFirstPost', $attributes);
        $this->assertArrayNotHasKey('isFirstPostLiked', $attributes);
    }

    #[Test]
    public function a_single_discussion_does_not_get_them(): void
    {
        $response = $this->send($this->request('GET', '/api/discussions/1', ['authenticatedAs' => 2]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayNotHasKey('isFirstPostLiked', $this->attributes($response));
    }

    #[Test]
    public function the_list_queries_the_same_however_many_discussions_it_has(): void
    {
        $few = $this->countQueries();

        foreach (range(3, 8) as $id) {
            $this->database()->table('discussions')->insert(['id' => $id, 'title' => "Discussion $id", 'slug' => "discussion-$id", 'created_at' => Carbon::now(), 'last_posted_at' => Carbon::now(), 'user_id' => 3, 'comment_count' => 1, 'last_post_number' => 1]);
            $this->database()->table('posts')->insert(['id' => $id, 'number' => 1, 'discussion_id' => $id, 'created_at' => Carbon::now(), 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Post</p></t>']);
            $this->database()->table('discussions')->where('id', $id)->update(['first_post_id' => $id]);
        }

        $this->assertSame($few, $this->countQueries());
    }

    /**
     * @return array<string, mixed>
     */
    private function listed(int $discussionId): array
    {
        $attributes = $this->listedAs(2)[$discussionId];

        return [
            'canLikeFirstPost' => $attributes['canLikeFirstPost'] ?? null,
            'isFirstPostLiked' => $attributes['isFirstPostLiked'] ?? null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listedAs(?int $userId): array
    {
        $response = $this->send($this->request('GET', '/api/discussions', $userId ? ['authenticatedAs' => $userId] : []));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $attributes = [];

        foreach (json_decode((string) $response->getBody(), true)['data'] as $discussion) {
            $attributes[(int) $discussion['id']] = $discussion['attributes'];
        }

        return $attributes;
    }

    private function like(int $discussionId, bool $liked): ResponseInterface
    {
        return $this->send($this->request('PATCH', "/api/discussions/$discussionId", [
            'authenticatedAs' => 2,
            'json' => [
                'data' => [
                    'type' => 'discussions',
                    'id' => (string) $discussionId,
                    'attributes' => ['isFirstPostLiked' => $liked],
                ],
            ],
        ]));
    }

    private function likeThePost(int $userId): void
    {
        $response = $this->send($this->request('PATCH', '/api/posts/1', [
            'authenticatedAs' => $userId,
            'json' => [
                'data' => [
                    'type' => 'posts',
                    'id' => '1',
                    'attributes' => ['isLiked' => true],
                ],
            ],
        ]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
    }

    private function likes(int $postId): bool
    {
        return $this->database()->table('post_likes')->where('post_id', $postId)->where('user_id', 2)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true)['data']['attributes'];
    }

    private function countQueries(): int
    {
        $this->listedAs(2);

        $connection = $this->database();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        $this->listedAs(2);

        $count = count($connection->getQueryLog());
        $connection->disableQueryLog();

        return $count;
    }
}
