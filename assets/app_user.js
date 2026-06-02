let page_map = {
    'pages/01_contact/contact_cards_user.php': '#page_contact_cards',
    'pages/02_floor_view/floor_view.php': '#page_floor_view'
};

function show_page(page_url) {
    let target_selector = page_map[page_url];

    $('.page_box:visible').stop(true, true).fadeOut(200, function () {
        $('.page_box').addClass('hidden');
        $(target_selector).removeClass('hidden').hide().load(page_url, function () {
            $(this).fadeIn(500);
        });
    });
}

function open_modal(title, url, data) {
    $('#modal_title').text(title);
    $('#modal_content').html('<div class="p-4 text-slate-500">Loading...</div>');
    $('#modal_mask').removeClass('hidden');
    $('#modal_box').removeClass('hidden').addClass('flex');
    $('#modal_content').load(url, data || {});
}

function close_modal() {
    $('#modal_mask').addClass('hidden');
    $('#modal_box').addClass('hidden').removeClass('flex');
    $('#modal_content').html('');
}

$(document).on('click', '.nav_btn', function () {
    $('.nav_btn').removeClass('bg-slate-900 text-white').addClass('bg-white border');
    $(this).removeClass('bg-white border').addClass('bg-slate-900 text-white');
    show_page($(this).data('page'));
});

$(document).on('click', '#modal_close, #modal_close_btn, #modal_mask', function () {
    close_modal();
});

$(document).on('click', '.seat_card_view', function () {
    open_modal('Seat Data', 'pages/02_floor_view/seat_detail.php', { object_id: $(this).data('id') });
});

$(function () {
    show_page('pages/01_contact/contact_cards_user.php');
});
