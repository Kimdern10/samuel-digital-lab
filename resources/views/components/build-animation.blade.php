@props(['host'])

{{-- A small website that builds itself. It starts finished, so it still makes sense without JavaScript or motion. --}}
<div {{ $attributes->class('build') }} data-build data-stage="3" aria-hidden="true">
    <div class="build__browser">
        <div class="build__bar"><i></i><i></i><i></i><span class="build__addr">{{ $host }}</span></div>
        <div class="build__page">
            <div class="build__block build__nav"><i></i><span><i></i><i></i><i></i></span></div>
            <div class="build__block build__hero"><div><i></i><i></i><b></b></div><em></em></div>
            <div class="build__block build__card"><em></em><i></i></div>
            <div class="build__block build__card"><em></em><i></i></div>
            <div class="build__block build__card"><em></em><i></i></div>
        </div>
    </div>

    <div class="build__phone">
        <div class="build__block build__hero"><div><i></i><i></i><b></b></div></div>
        <div class="build__block build__card"><em></em><i></i></div>
        <div class="build__block build__card"><em></em><i></i></div>
    </div>

    <div class="build__chat">
        <p>Hello, I need a website for my shop.</p>
        <p>Great! What should your customers be able to do on it?</p>
    </div>

    <div class="build__quote">
        <b>Your quote</b>
        <span>Fixed price</span>
        <span>Launch date</span>
        <span>List of pages</span>
    </div>

    <div class="build__live">Your website is live</div>
</div>
