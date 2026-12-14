@extends('layouts.frontend')
@section('title', 'Testimonials')
@section('content')
<section class="page-hero"><div class="container"><h1>Testimonials</h1><p>What shop partners say about {{ config('brand.name') }}.</p></div></section>
<section class="section"><div class="container grid-3">
    <div class="quote"><p>“Ordering is simple and stock quality is consistent. Our shop reorders every month.”</p><strong>Ramesh Patel</strong><span>Shop Owner, Ahmedabad</span></div>
    <div class="quote"><p>“Good range for men, women and kids. The team understands retailer needs.”</p><strong>Sneha Shah</strong><span>Retail Partner, Surat</span></div>
    <div class="quote"><p>“Fast response and reliable models. Registration as a shop owner was easy.”</p><strong>Imran Khan</strong><span>Footwear Store, Vadodara</span></div>
    <div class="quote"><p>“We get the sizes and colors we ask for. Helpful for seasonal demand.”</p><strong>Meena Joshi</strong><span>Shop Owner, Rajkot</span></div>
    <div class="quote"><p>“Clean catalog and clear pricing. Perfect for our multi-brand outlet.”</p><strong>Karan Desai</strong><span>Outlet Manager, Bharuch</span></div>
    <div class="quote"><p>“Support team is responsive. Bulk orders are handled smoothly.”</p><strong>Nilesh Trivedi</strong><span>Distributor Partner</span></div>
</div></section>
@endsection
