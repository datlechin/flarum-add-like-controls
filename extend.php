<?php

/*
 * This file is part of datlechin/flarum-add-like-controls.
 *
 * Copyright (c) 2021 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\AddLikeControls;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Discussion\Discussion;
use Flarum\Extend;
use Flarum\User\User;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ApiResource(DiscussionResource::class))
        ->fields(Api\DiscussionResourceFields::class),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-likes', fn () => [
            (new Extend\Model(Discussion::class))
                ->belongsToMany('firstPostLikes', User::class, 'post_likes', 'post_id', 'user_id', 'first_post_id'),

            (new Extend\ApiResource(DiscussionResource::class))
                ->fields(Api\FirstPostLikeFields::class)
                ->endpoint([Endpoint\Index::class, Endpoint\Update::class], fn (Endpoint\Index|Endpoint\Update $endpoint) => $endpoint
                    ->beforeSerialization((new Api\LoadFirstPostLikes)(...))),
        ]),
];
