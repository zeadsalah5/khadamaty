<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * فورم «اكتب تقييمك» على /reviews: أي زائر يكتب، والتقييم بيتحفظ pending
 * ومابيظهرش غير بعد الاعتماد. الموبايل مابيظهرش أبداً.
 */
class ReviewSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    protected function payload(array $override = []): array
    {
        return array_merge([
            'rating' => 5,
            'body'   => 'الفني جه في معاده وغسل التكييف كويس والتبريد رجع زي الأول.',
            'name'   => 'محمد من الاختبار',
            'phone'  => '+20 101 234 5678',
        ], $override);
    }

    public function test_reviews_page_shows_write_form(): void
    {
        $this->get('/reviews')
            ->assertOk()
            ->assertSee('اكتب تقييمك')
            ->assertSee('action="' . route('reviews.store') . '"', false)
            ->assertSee('name="website"', false)
            ->assertSee('id="rating-5"', false)
            ->assertSee('id="rating-1"', false);
    }

    public function test_valid_review_is_saved_pending_and_not_public_until_approved(): void
    {
        $this->from('/reviews')->post('/reviews', $this->payload())
            ->assertRedirect(route('reviews') . '#write')
            ->assertSessionHas('review_success');

        $review = Review::firstOrFail();
        $this->assertSame('pending', $review->status);
        $this->assertSame('01012345678', $review->phone);
        $this->assertSame(5, $review->rating);
        $this->assertNotNull($review->ip);

        $this->get('/reviews')->assertOk()->assertDontSee('الفني جه في معاده');

        $review->update(['status' => 'approved']);
        Cache::flush();

        $this->get('/reviews')->assertOk()
            ->assertSee('الفني جه في معاده')
            ->assertSee('محمد من الاختبار')
            ->assertDontSee('01012345678');
    }

    public function test_page_with_flash_message_is_not_cached(): void
    {
        $this->post('/reviews', $this->payload());

        $res = $this->get('/reviews')->assertOk()->assertSee('وصلنا تقييمك');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));

        // الزيارة اللي بعدها: الرسالة راحت والكاش العادي رجع.
        $res2 = $this->get('/reviews')->assertOk()->assertDontSee('وصلنا تقييمك');
        $this->assertStringNotContainsString('no-store', (string) $res2->headers->get('Cache-Control'));
    }

    public function test_home_shows_approved_reviews_only(): void
    {
        $this->post('/reviews', $this->payload());
        $this->get('/')->assertOk()->assertDontSee('الفني جه في معاده')->assertSee('كن أول من يقيّمنا');

        Review::firstOrFail()->update(['status' => 'approved']); // الـ observer بيمسح الكاش

        $this->get('/')->assertOk()->assertSee('الفني جه في معاده')->assertSee('محمد من الاختبار')
            ->assertDontSee('كن أول من يقيّمنا')->assertDontSee('01012345678');
    }

    public function test_status_cannot_be_forced_from_the_form(): void
    {
        $this->post('/reviews', $this->payload(['status' => 'approved']));

        $this->assertSame('pending', Review::firstOrFail()->status);
    }

    public function test_missing_fields_return_errors_in_review_bag_and_save_nothing(): void
    {
        $this->from('/reviews')->post('/reviews', ['name' => '', 'body' => 'قصير'])
            ->assertRedirect(route('reviews') . '#write')
            ->assertSessionHasErrorsIn('review', ['rating', 'body', 'name']);

        $this->assertSame(0, Review::count());
    }

    public function test_phone_is_optional(): void
    {
        $this->post('/reviews', $this->payload(['phone' => '']))->assertSessionHasNoErrors();

        $this->assertNull(Review::firstOrFail()->phone);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/reviews', $this->payload(['website' => 'http://spam.example']))
            ->assertSessionHasErrorsIn('review', ['website']);

        $this->assertSame(0, Review::count());
    }

    public function test_rating_out_of_range_is_rejected(): void
    {
        $this->post('/reviews', $this->payload(['rating' => 7]))
            ->assertSessionHasErrorsIn('review', ['rating']);

        $this->assertSame(0, Review::count());
    }
}
