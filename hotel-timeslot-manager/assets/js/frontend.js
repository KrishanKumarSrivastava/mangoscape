jQuery(document).ready(function($) {
    // Frontend interactivity can be added here
    // Currently the frontend is mostly static display
    
    // Example: Add click handlers to contact links
    $('.htm-timeslot-card').each(function() {
        $(this).on('mouseenter', function() {
            $(this).css('cursor', 'pointer');
        });
    });
});
