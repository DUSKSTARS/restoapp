$(function () {
    // Récupère la barre de navigation principale.
    const nav = $('#mainNav');
    // Ajoute une classe lorsque la page est défilée.
    $(window).on('scroll', function () { nav.toggleClass('scrolled', $(window).scrollTop() > 40); }).trigger('scroll');

    // Intercepte tous les boutons ouvrant une demande de réservation.
    $('[data-reservation]').on('click', function () {
        // Récupère le type de prestation demandé.
        const type = $(this).data('reservation');
        // Récupère éventuellement l’identifiant du repas ou du menu.
        const menuId = $(this).data('menu-id');
        const dishId = $(this).data('dish-id');
        $('#reservationType').val(type);
        $('.event-fields,.server-fields,.menu-fields,.dish-fields').hide();
        $('#reservationForm [name="guest_count"]').prop('required', false);
        $('#reservationForm [name="server_count"]').prop('required', false);
        $('#reservationForm [name="menu_ids[]"]').prop('required', false).val([]);
        $('#reservationForm [name="dish_ids[]"]').prop('required', false).val([]);
        $('#dishLocation').prop('required', false);

        if (type === 'restaurant') {
            $('#reservationTitle').text('Commander un repas');
            $('.dish-fields').show();
            $('#reservationForm [name="dish_ids[]"]').prop('required', true);
            $('#dishLocation').prop('required', true);
            if (dishId) $('#reservationForm [name="dish_ids[]"]').val([String(dishId)]);
        }
        if (type === 'servers') {
            $('#reservationTitle').text('Réserver des serveurs');
            $('.event-fields,.server-fields').show();
            $('#reservationForm [name="guest_count"]').prop('required', true);
            $('#reservationForm [name="server_count"]').prop('required', true);
        }
        if (type === 'menu') {
            $('#reservationTitle').text('Réserver un menu');
            $('.event-fields,.menu-fields').show();
            $('#reservationForm [name="guest_count"]').prop('required', true);
            $('#reservationForm [name="menu_ids[]"]').prop('required', true);
            if (menuId) $('#reservationForm [name="menu_ids[]"]').val([String(menuId)]);
        }
        if (type === 'combined') {
            $('#reservationTitle').text('Menu & équipe de serveurs');
            $('.event-fields,.server-fields,.menu-fields').show();
            $('#reservationForm [name="guest_count"]').prop('required', true);
            $('#reservationForm [name="server_count"]').prop('required', true);
            $('#reservationForm [name="menu_ids[]"]').prop('required', true);
        }
        if (type === 'quote') {
            $('#reservationTitle').text('Demander un devis');
            $('.event-fields,.server-fields,.menu-fields').show();
            $('#reservationForm [name="guest_count"]').prop('required', true);
        }
        new bootstrap.Modal(document.getElementById('reservationModal')).show();
    });

    $('#reservationForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const submit = $form.find('[type="submit"]');
        submit.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Envoi...');
        $.ajax({
            url: 'api/reservation.php',
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.success) {
                window.open(response.whatsapp_url, '_blank');
                bootstrap.Modal.getInstance(document.getElementById('reservationModal')).hide();
                alert('Votre demande a été enregistrée. WhatsApp va s’ouvrir pour l’envoi final.');
                $form[0].reset();
            } else {
                alert(response.message || 'Impossible d’enregistrer la demande.');
            }
        }).fail(function (xhr) {
            const data = xhr.responseJSON;
            alert((data && data.message) || 'Une erreur est survenue.');
        }).always(function () {
            submit.prop('disabled', false).html('<i class="bi bi-whatsapp"></i> Envoyer sur WhatsApp');
        });
    });
});
