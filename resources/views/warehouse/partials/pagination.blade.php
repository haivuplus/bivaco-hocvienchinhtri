@if ($paginator->hasPages())
    <nav class="wh-pager" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <ul class="wh-pager__list">
            @if ($paginator->onFirstPage())
                <li class="wh-pager__item wh-pager__item--disabled" aria-disabled="true" aria-label="{{ __('Previous') }}">
                    <span class="wh-pager__link" aria-hidden="true">
                        <i class="material-icons-outlined wh-pager__icon">chevron_left</i>
                    </span>
                </li>
            @else
                <li class="wh-pager__item">
                    <a class="wh-pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous') }}">
                        <i class="material-icons-outlined wh-pager__icon" aria-hidden="true">chevron_left</i>
                    </a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="wh-pager__item wh-pager__item--disabled" aria-disabled="true">
                        <span class="wh-pager__link">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="wh-pager__item wh-pager__item--active" aria-current="page">
                                <span class="wh-pager__link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="wh-pager__item">
                                <a class="wh-pager__link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="wh-pager__item">
                    <a class="wh-pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next') }}">
                        <i class="material-icons-outlined wh-pager__icon" aria-hidden="true">chevron_right</i>
                    </a>
                </li>
            @else
                <li class="wh-pager__item wh-pager__item--disabled" aria-disabled="true" aria-label="{{ __('Next') }}">
                    <span class="wh-pager__link" aria-hidden="true">
                        <i class="material-icons-outlined wh-pager__icon">chevron_right</i>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
