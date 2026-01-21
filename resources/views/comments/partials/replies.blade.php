@foreach($replies as $reply)
    @include('comments.partials.reply', ['reply' => $reply])
@endforeach