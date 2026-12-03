<section id="reviews" aria-labelledby="reviews-heading" class="border-t border-border pt-10">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 id="reviews-heading" class="text-2xl font-bold text-foreground">{{ __('public.product.reviews_title') }}</h2>
        @if ($reviewCount > 0)
            <x-rating :average="$averageRating" :count="$reviewCount" class="text-base" />
        @endif
    </div>
    @if ($reviews->isEmpty())
        <p class="mt-4 text-sm text-muted-foreground"><span class="font-semibold text-foreground">{{ __('public.product.no_reviews') }}.</span> {{ __('public.product.no_reviews_body') }}</p>
    @else
        <ul class="mt-6 grid gap-6 md:grid-cols-2">
            @foreach ($reviews as $review)
                <li class="rounded-lg border border-border bg-card p-5">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="flex" role="img" aria-label="{{ __('public.product.review_stars', ['rating' => $review->rating]) }}">
                            @for ($star = 1; $star <= 5; $star++)
                                <x-icon name="star" @class(['h-4 w-4', 'fill-current text-foreground' => $star <= $review->rating, 'text-border' => $star > $review->rating]) />
                            @endfor
                        </span>
                        <span class="text-sm font-semibold text-foreground">{{ $review->reviewerName() }}</span>
                        @if ($review->orderItem)
                            <span class="text-sm text-muted-foreground">{{ $review->orderItem->size }}, {{ $review->orderItem->color }}</span>
                        @endif
                    </div>
                    @if ($review->body)
                        <p class="mt-3 text-sm leading-6 text-muted-foreground">{{ $review->body }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
