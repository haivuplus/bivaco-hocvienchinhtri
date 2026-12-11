<script>
    $(document).ready(function() {
        @php
            $types = ['success', 'error', 'info', 'warning'];
        @endphp

        // Session messages

        @foreach ($types as $type)
            @if (session()->has($type))
                setTimeout(function() {
                    toastr.{{ $type }}(@json(session($type)));
                }, 600);
                @break
            @endif
        @endforeach

        // Validation errors
        @if ($errors->any())
            @foreach ($errors->all() as $error)
                setTimeout(function() {
                    toastr.error(@json($error));
                }, 600);
            @endforeach
        @endif
    });

</script>
