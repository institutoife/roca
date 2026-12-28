@props(['title', 'description', 'href', 'image', 'alt', 'icon', 'label'])
<a class="home-resource" href="{{ $href }}">
    <div class="home-resource-photo">
        <x-home-photo :name="$image" :alt="$alt" :width="800" :height="534" />
    </div>
    <div class="home-resource-body">
        <div class="home-resource-title"><x-home-icon :name="$icon" /><h3>{{ $title }}</h3></div>
        <p>{{ $description }}</p>
        <span class="home-text-link">{{ $label }} <x-home-icon name="arrow" /></span>
    </div>
</a>
