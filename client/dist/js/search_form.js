(function ($) {

    $('#search-form').fadeOut('fast');
    headerSearch();

    function headerSearch() {
        var $searchFormBlock = $('.about-search-block');
        var $searchForm = $('#search-form');
        var $openTrigger = $('#search-open-trigger');
        var $closeTrigger = $('.form-action > .secondary', $searchForm);
        var $formInput = $('.form-search', $searchForm);
        var $animationDuration = 500;
        $openTrigger.on('click', function () {
            $(this).attr({'aria-expanded': 'true'});
            $searchForm.show().addClass('opening').removeClass('closing');
            $formInput.focus();
        });
        $closeTrigger.on('click', function () {
            $openTrigger.attr({'aria-expanded': 'false'});
            $searchForm.addClass('closing').removeClass('opening');
            setTimeout(function () {
                $searchForm.hide();
                $openTrigger.focus();
            }, $animationDuration);
        });
        $(document).on('keydown', function (e) {
            if (e.keyCode === 27) {
                // ESC
                var $active = document.activeElement;
                var $ancestor = $($active).closest('.about-search-block');
                if ($ancestor.length > 0) {
                    $openTrigger.attr({ 'aria-expanded': 'false' });
                    $searchForm.addClass('closing').removeClass('opening');
                    setTimeout(function () {
                        $searchForm.hide();
                        $openTrigger.focus();
                    }, $animationDuration);
                }
            }
        });
    }

    // function closeSearch() {
    //     var $searchFormBlock = $('.about-search-block');
    //     var $menuItems = $searchFormBlock
    //         .find('ul > li > a')
    //         .add('ul > li > .trigger > .button');
    //     var $searchForm = $('#search-form');
    //     var $searchTrigger = $('#search-open-trigger');
    //     $searchForm.removeClass('opening').removeClass('closing').hide();
    //     $menuItems.show();
    //     $searchTrigger.attr({ 'aria-expanded': 'false' });
    // }
    //
    // function mobileSearch() {
    //     var $searchForm = $('#mob-search-form');
    //     var $openTrigger = $('#mob-search-open-trigger');
    //     var $closeTrigger = $('.form-action > .secondary', $searchForm);
    //     var $formInput = $('.form-search', $searchForm);
    //     var $animationDuration = 500;
    //     $openTrigger.on('click', function (e) {
    //         e.stopImmediatePropagation();
    //         if ($searchForm.is(':hidden')) {
    //             $(this).attr({ 'aria-expanded': 'true' });
    //             $searchForm.show().addClass('opening').removeClass('closing');
    //             $formInput.focus();
    //         } else {
    //             $(this).attr({ 'aria-expanded': 'false' });
    //             $searchForm.addClass('closing').removeClass('opening');
    //             setTimeout(function () {
    //                 $searchForm.hide();
    //             }, $animationDuration);
    //         }
    //     });
    //     $closeTrigger.on('click', function () {
    //         $openTrigger.attr({ 'aria-expanded': 'false' });
    //         $searchForm.addClass('closing').removeClass('opening');
    //         setTimeout(function () {
    //             $searchForm.hide();
    //             // $menuItems.show();
    //             $openTrigger.focus();
    //         }, $animationDuration);
    //     });
    //     $(document).on('keydown', function (e) {
    //         if (e.keyCode === 27) {
    //             // ESC
    //             $openTrigger.attr({ 'aria-expanded': 'false' });
    //             $searchForm.addClass('closing').removeClass('opening');
    //             setTimeout(function () {
    //                 $searchForm.hide();
    //                 // $menuItems.show();
    //                 $openTrigger.focus();
    //             }, $animationDuration);
    //         }
    //     });
    // }
    //
    // function closeMobileSearch() {
    //     var $searchForm = $('#mob-search-form');
    //     var $searchTrigger = $('#mob-search-open-trigger');
    //     $searchForm.removeClass('opening').removeClass('closing').hide();
    //     $searchTrigger.attr({ 'aria-expanded': 'false' });
    // }
})(jQuery);
