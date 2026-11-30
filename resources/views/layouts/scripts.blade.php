<script src="{{ asset('js/vendor/jquery-3.5.1.min.js') }}"></script>
<script src="{{ asset('js/vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/vendor/OverlayScrollbars.min.js') }}"></script>
<script src="{{ asset('js/vendor/autoComplete.min.js') }}"></script>
<script src="{{ asset('js/vendor/clamp.min.js') }}"></script>

<script src="{{ asset('icon/acorn-icons.js') }}"></script>
<script src="{{ asset('icon/acorn-icons-interface.js') }}"></script>

<script src="{{ asset('js/vendor/Chart.bundle.min.js') }}"></script>
<script src="{{ asset('js/vendor/chartjs-plugin-datalabels.js') }}"></script>
<script src="{{ asset('js/vendor/chartjs-plugin-rounded-bar.min.js') }}"></script>
<script src="{{ asset('js/vendor/glide.min.js') }}"></script>
<script src="{{ asset('js/vendor/intro.min.js') }}"></script>
<script src="{{ asset('js/vendor/select2.full.min.js') }}"></script>
<script src="{{ asset('js/vendor/plyr.min.js') }}"></script>
<!-- Vendor Scripts End -->

<!-- Template Base Scripts Start -->
<script src="{{ asset('js/base/helpers.js') }}"></script>
<script src="{{ asset('js/base/globals.js') }}"></script>
<script src="{{ asset('js/base/nav.js') }}"></script>
<script src="{{ asset('js/base/search.js') }}"></script>
<script src="{{ asset('js/base/settings.js') }}"></script>
<!-- Template Base Scripts End -->


<!-- Page Specific Scripts Start -->

<!-- Page Specific Scripts Start -->
<script src="{{ asset('js/cs/charts.extend.js') }}"></script>


<script src="{{ asset('js/common.js') }}"></script>
<script src="{{ asset('js/scripts.js') }}"></script>
<!-- Page Specific Scripts End -->

<script>
    (function () {
        var m = document.querySelector('.nav-container .menu-container');
        if (!m) return;
        m.addEventListener('wheel', function (e) {
            if (m.scrollWidth > m.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                e.preventDefault();
                m.scrollLeft += e.deltaY;
            }
        }, { passive: false });
    })();
</script>

@stack('scripts')
