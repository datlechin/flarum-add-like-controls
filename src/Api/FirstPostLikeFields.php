<?php

/*
 * This file is part of datlechin/flarum-add-like-controls.
 *
 * Copyright (c) 2021 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\AddLikeControls\Api;

use Flarum\Api\Context;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;
use Flarum\Likes\Event\PostWasLiked;
use Flarum\Likes\Event\PostWasUnliked;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Lets the discussion list like the first post, which the list does not load.
 */
class FirstPostLikeFields
{
    public function __construct(
        protected Dispatcher $events
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('canLikeFirstPost')
                ->visible(self::visible(...))
                ->get(fn (Discussion $discussion, Context $context) => self::canLike($discussion, $context)),

            Schema\Boolean::make('isFirstPostLiked')
                ->description('Whether you like the first post. Set it to like or unlike the first post.')
                ->visible(self::visible(...))
                ->get(fn (Discussion $discussion, Context $context) => $discussion->firstPostLikes->contains('id', $context->getActor()->id))
                ->writable(fn (Discussion $discussion, Context $context) => $context->updating() && self::canLike($discussion, $context))
                ->set(function (Discussion $discussion, bool $liked, Context $context) {
                    $discussion->afterSave(fn (Discussion $discussion) => $this->like($discussion, $liked, $context));
                }),
        ];
    }

    protected static function visible(Discussion $discussion, Context $context): bool
    {
        return ! $context->getActor()->isGuest()
            && ($context->listing(DiscussionResource::class) || $context->updating(DiscussionResource::class));
    }

    protected static function canLike(Discussion $discussion, Context $context): bool
    {
        $post = $discussion->firstPost;

        return $post !== null && $post->hidden_at === null && $context->getActor()->can('like', $post);
    }

    /**
     * Does what setting `isLiked` on the post does in Likes.
     */
    protected function like(Discussion $discussion, bool $liked, Context $context): void
    {
        $actor = $context->getActor();
        $post = $discussion->firstPost;

        if ($post === null) {
            return;
        }

        $currentlyLiked = $discussion->firstPostLikes()->where('post_likes.user_id', $actor->id)->exists();

        if ($liked && ! $currentlyLiked) {
            $discussion->firstPostLikes()->attach($actor->id);

            $this->events->dispatch(new PostWasLiked($post, $actor));
        } elseif (! $liked && $currentlyLiked) {
            $discussion->firstPostLikes()->detach($actor->id);

            $this->events->dispatch(new PostWasUnliked($post, $actor));
        }

        $discussion->unsetRelation('firstPostLikes');
    }
}
