<?php use App\Support\Dates; ?>
<article class="comment">
    <p class="comment__meta"><strong><?= $comment->name ?></strong> · <time datetime="<?= $comment->created->format(DATE_ATOM) ?>"><?= Dates::long($comment->created) ?></time></p>
    <p class="comment__body"><?= $comment->body ?></p>
</article>
