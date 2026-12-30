$(function () {
    // Récupère le jeton CSRF placé dans la page administrateur.
    const csrf = $('input[name="csrf"]').first().val();

    // Affiche uniquement l’onglet demandé.
    function showTab(name) {
        $('.tab-panel').removeClass('active');
        $('#' + name).addClass('active');
        $('.side-link').removeClass('active');
        $('.side-link[data-tab="' + name + '"]').addClass('active');
    }
    $('.side-link').on('click', function(){showTab($(this).data('tab'));});
    $('[data-tab-action]').on('click',function(){showTab($(this).data('tab-action'));});

    function post(data) {
        data.csrf = csrf;
        return $.ajax({url:'../api/admin.php',method:'POST',data,dataType:'json'});
    }
    function toast(message, error) {
        alert((error?'Erreur : ':'') + message);
    }

    let inactivityTimer = null;
    let lastActivityAt = Date.now();
    function resetInactivityTimer() {
        lastActivityAt = Date.now();
        if (inactivityTimer) clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(function () {
            window.location.href = 'logout.php?expired=1';
        }, 7 * 60 * 1000);
    }
    ['mousedown','mousemove','keydown','touchstart','scroll','click'].forEach(function (eventName) {
        document.addEventListener(eventName, resetInactivityTimer, {passive:true});
    });
    resetInactivityTimer();
    setInterval(function () {
        if (Date.now() - lastActivityAt < 7 * 60 * 1000) {
            post({action:'heartbeat'}).fail(function(){});
        }
    }, 60 * 1000);

    $('.status-select').on('change',function(){
        const $tr=$(this).closest('tr');
        post({action:'status',id:$tr.data('request'),status:$(this).val()}).done(r=>toast(r.message)).fail(x=>toast(x.responseJSON?.message||'Modification impossible',true));
    });
    $('#capacityForm,#passwordForm').on('submit',function(e){
        e.preventDefault();
        const $form=$(this);
        post($(this).serializeArray().reduce((o,x)=>(o[x.name]=x.value,o),{}))
            .done(function(r){toast(r.message);if(r.success&&$form.attr('id')==='passwordForm')$form[0].reset();})
            .fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });
    $('#settingsForm').on('submit',function(e){
        e.preventDefault();
        const formData=new FormData(this);
        $.ajax({url:'../api/admin.php',method:'POST',data:formData,processData:false,contentType:false,dataType:'json'})
            .done(r=>{toast(r.message);location.reload();})
            .fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('#addCategory').on('click',function(){openCategoryForm();});
    $('.edit-category').on('click',function(){const tr=$(this).closest('tr');openCategoryForm(tr.data('category'),tr.find('td').eq(0).text(),tr.find('td').eq(1).text());});
    function openCategoryForm(id='',name='',sort=0){
        $('#crudTitle').text(id?'Modifier la catégorie':'Ajouter une catégorie');
        $('#crudAction').val('category_save');$('#crudId').val(id||'');
        $('#crudBody').html(`<div class="row g-3"><div class="col-md-8"><label class="form-label">Nom *</label><input class="form-control" name="name" value="${$('<div>').text(name).html()}" required></div><div class="col-md-4"><label class="form-label">Ordre</label><input class="form-control" type="number" name="sort_order" value="${sort}"></div></div>`);
        $('#crudForm [type="submit"]').show();
        new bootstrap.Modal(document.getElementById('crudModal')).show();
    }
    $('.delete-category').on('click',function(){
        if(!confirm('Supprimer cette catégorie ?'))return;
        post({action:'category_delete',id:$(this).closest('tr').data('category')}).done(()=>location.reload()).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('.dish-popular,.dish-active').on('change',function(){
        const $tr=$(this).closest('tr');
        post({action:'dish_toggle',id:$tr.data('dish'),field:$(this).hasClass('dish-popular')?'popular':'active',value:$(this).is(':checked')?1:0})
            .fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });
    let dishCategoriesCache=null;
    function loadDishCategories() {
        if(dishCategoriesCache)return $.Deferred().resolve({success:true,categories:dishCategoriesCache}).promise();
        return post({action:'dish_categories'}).done(r=>{dishCategoriesCache=r.categories||[];});
    }
    function dishForm(dish = null, categories = []) {
        const isEdit = dish !== null;
        $('#crudForm [type="submit"]').show();
        $('#crudTitle').text(isEdit ? 'Modifier le plat' : 'Ajouter un plat');
        $('#crudAction').val('dish_save');
        $('#crudId').val(isEdit ? dish.id : '');
        let opts='<option value="">Sans catégorie</option>'+categories.map(c=>`<option value="${c.id}">${c.name}</option>`).join('');
        $('#crudBody').html(`<div class="row g-3"><div class="col-md-6"><label class="form-label">Nom *</label><input class="form-control" name="name" required></div><div class="col-md-6"><label class="form-label">Catégorie</label><select class="form-select" name="category_id">${opts}</select></div><div class="col-md-6"><label class="form-label">Prix (FCFA)</label><input class="form-control" type="number" min="0" step="1" name="price"></div><div class="col-md-6"><label class="form-label">Image depuis la galerie</label><input class="form-control" type="file" name="image" accept="image/*"></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4"></textarea></div><div class="col-12"><label><input type="checkbox" name="popular"> Plat populaire</label> <label class="ms-3"><input type="checkbox" name="active" checked> Actif / publié</label></div></div>`);
        if (isEdit) {
            $('#crudBody [name="name"]').val(dish.name);
            $('#crudBody [name="category_id"]').val(dish.category_id || '');
            $('#crudBody [name="price"]').val(dish.price || '');
            $('#crudBody [name="description"]').val(dish.description || '');
            $('#crudBody [name="popular"]').prop('checked', Number(dish.popular) === 1);
            $('#crudBody [name="active"]').prop('checked', Number(dish.active) === 1);
        }
        new bootstrap.Modal(document.getElementById('crudModal')).show();
    }

    function getDish(id) {
        return post({action:'dish_get',id});
    }

    $('#addDish').on('click',function(){
        loadDishCategories().done(r=>dishForm(null,r.categories));
    });
    $('.edit-dish').on('click',function(){
        const id=$(this).closest('tr').data('dish');
        $.when(getDish(id),loadDishCategories()).done(function(dishResponse,categoriesResponse){
            dishForm(dishResponse[0].dish,categoriesResponse[0].categories);
        }).fail(function(){toast('Impossible de charger le plat',true);});
    });
    $('.view-dish').on('click',function(){
        const id=$(this).closest('tr').data('dish');
        getDish(id).done(r=>{
            const d=r.dish;
            $('#crudTitle').text('Détails du plat');
            $('#crudAction').val('');
            $('#crudId').val('');
            $('#crudBody').html(
                `<div class="row g-3"><div class="col-md-4">${d.image ? `<img src="${$('<div>').text(d.image).html().replace(/"/g,'&quot;')}" class="img-fluid rounded" alt="">` : `<div class="bg-light rounded p-5 text-center"><i class="bi bi-egg-fried fs-1"></i></div>`}</div><div class="col-md-8"><h3>${$('<div>').text(d.name).html()}</h3><p class="text-muted">${$('<div>').text(d.category_name || 'Sans catégorie').html()}</p><p>${$('<div>').text(d.description || 'Aucune description').html()}</p><strong>${d.price !== null ? Number(d.price).toLocaleString('fr-FR')+' FCFA' : 'Prix non défini'}</strong><div class="mt-3"><span class="badge ${Number(d.popular) ? 'text-bg-warning':'text-bg-light'}">${Number(d.popular) ? 'Plat populaire':'Standard'}</span> <span class="badge ${Number(d.active) ? 'text-bg-success':'text-bg-secondary'}">${Number(d.active) ? 'Publié':'Inactif'}</span></div></div></div>`
            );
            $('#crudForm [type="submit"]').hide();
            new bootstrap.Modal(document.getElementById('crudModal')).show();
        }).fail(x=>toast(x.responseJSON?.message||'Impossible de charger le plat',true));
    });
    $('.delete-dish').on('click',function(){
        if(!confirm('Supprimer ce plat ?'))return;
        const id=$(this).closest('tr').data('dish');
        post({action:'dish_delete',id}).done(()=>location.reload()).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('#addMenu').on('click',function(){openMenuForm();});
    $('.edit-menu').on('click',function(){
        const card=$(this).closest('.menu-admin-card');openMenuForm(card.data('menu'),card);
    });
    function openMenuForm(id='',card=null){
        $('#crudTitle').text(id?'Modifier le menu':'Ajouter un menu');$('#crudAction').val('menu_save');$('#crudId').val(id||'');
        const name=card?card.find('h3').text():'';const occasion=card?card.find('span').text():'';const desc=card?card.find('p').text():'';
        $('#crudBody').html(`<div class="row g-3"><div class="col-md-6"><label class="form-label">Nom</label><input class="form-control" name="name" value="${name}" required></div><div class="col-md-6"><label class="form-label">Occasion</label><select class="form-select" name="occasion"><option>Mariage</option><option>Anniversaire</option><option>Baptême</option><option>Cérémonie</option><option>Entreprise</option></select></div><div class="col-md-4"><label class="form-label">Prix (FCFA)</label><input class="form-control" type="number" min="0" name="price"></div><div class="col-md-4"><label class="form-label">Minimum convives</label><input class="form-control" type="number" min="1" name="guest_min" value="1"></div><div class="col-md-4"><label class="form-label">Maximum convives</label><input class="form-control" type="number" min="1" name="guest_max"></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description">${desc}</textarea></div><div class="col-12"><label><input type="checkbox" name="active" checked> Actif</label></div></div>`);
        if(card)$('#crudBody [name="occasion"]').val(occasion);
        new bootstrap.Modal(document.getElementById('crudModal')).show();
    }
    $('.delete-menu').on('click',function(){
        if(!confirm('Supprimer ce menu ?'))return;
        post({action:'menu_delete',id:$(this).closest('.menu-admin-card').data('menu')}).done(()=>location.reload()).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('#addGallery').on('click',function(){openGalleryForm();});
    $('.edit-gallery').on('click',function(){
        const id=$(this).closest('tr').data('gallery');
        post({action:'gallery_get',id}).done(r=>openGalleryForm(r.item)).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });
    function openGalleryForm(item=null){
        $('#crudForm [type="submit"]').show();
        $('#crudTitle').text(item?'Modifier le média':'Ajouter un média');
        $('#crudAction').val('gallery_save');$('#crudId').val(item?item.id:'');
        $('#crudBody').html(`<div class="row g-3"><div class="col-md-8"><label class="form-label">Titre *</label><input class="form-control" name="title" required></div><div class="col-md-4"><label class="form-label">Type</label><select class="form-select" name="media_type"><option value="image">Image</option><option value="video">Vidéo</option></select></div><div class="col-md-6"><label class="form-label">Fichier depuis la galerie</label><input class="form-control" type="file" name="media_file" accept="image/*,video/*"></div><div class="col-md-6"><label class="form-label">Miniature locale (vidéo)</label><input class="form-control" type="file" name="thumbnail_file" accept="image/*"></div><div class="col-md-3"><label class="form-label">Ordre d’affichage</label><input class="form-control" type="number" name="sort_order" value="0"></div><div class="col-md-3 d-flex align-items-end"><label><input type="checkbox" name="active" checked> Publié</label></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div></div>`);
        if(item){
            $('#crudBody [name="title"]').val(item.title);
            $('#crudBody [name="media_type"]').val(item.media_type);
            $('#crudBody [name="sort_order"]').val(item.sort_order);
            $('#crudBody [name="description"]').val(item.description||'');
            $('#crudBody [name="active"]').prop('checked',Number(item.active)===1);
        }
        new bootstrap.Modal(document.getElementById('crudModal')).show();
    }
    $('.gallery-active').on('change',function(){
        post({action:'gallery_toggle',id:$(this).closest('tr').data('gallery'),value:$(this).is(':checked')?1:0}).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });
    $('.delete-gallery').on('click',function(){
        if(!confirm('Supprimer ce média ?'))return;
        post({action:'gallery_delete',id:$(this).closest('tr').data('gallery')}).done(()=>location.reload()).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('#addTestimonial').on('click',function(){openTestimonialForm();});
    $('.edit-testimonial').on('click',function(){
        post({action:'testimonial_get',id:$(this).closest('tr').data('testimonial')}).done(r=>openTestimonialForm(r.item)).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });
    function openTestimonialForm(item=null){
        $('#crudForm [type="submit"]').show();
        $('#crudTitle').text(item?'Modifier le témoignage':'Ajouter un témoignage');
        $('#crudAction').val('testimonial_save');$('#crudId').val(item?item.id:'');
        $('#crudBody').html(`<div class="row g-3"><div class="col-md-6"><label class="form-label">Nom du client *</label><input class="form-control" name="author_name" required></div><div class="col-md-6"><label class="form-label">Fonction / événement</label><input class="form-control" name="author_role" placeholder="Mariage, client vérifié..."></div><div class="col-md-8"><label class="form-label">Photo depuis la galerie</label><input class="form-control" type="file" name="photo" accept="image/*"></div><div class="col-md-4"><label class="form-label">Note</label><select class="form-select" name="rating"><option value="5">5 étoiles</option><option value="4">4 étoiles</option><option value="3">3 étoiles</option><option value="2">2 étoiles</option><option value="1">1 étoile</option></select></div><div class="col-12"><label class="form-label">Témoignage *</label><textarea class="form-control" name="message" rows="5" required></textarea></div><div class="col-12"><label><input type="checkbox" name="active" checked> Publié</label></div></div>`);
        if(item){
            $('#crudBody [name="author_name"]').val(item.author_name);
            $('#crudBody [name="author_role"]').val(item.author_role||'');
            $('#crudBody [name="rating"]').val(item.rating);
            $('#crudBody [name="message"]').val(item.message);
            $('#crudBody [name="active"]').prop('checked',Number(item.active)===1);
        }
        new bootstrap.Modal(document.getElementById('crudModal')).show();
    }
    $('.testimonial-active').on('change',function(){
        post({action:'testimonial_toggle',id:$(this).closest('tr').data('testimonial'),value:$(this).is(':checked')?1:0}).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });
    $('.delete-testimonial').on('click',function(){
        if(!confirm('Supprimer ce témoignage ?'))return;
        post({action:'testimonial_delete',id:$(this).closest('tr').data('testimonial')}).done(()=>location.reload()).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('#crudForm').on('submit',function(e){
        e.preventDefault();
        if(['gallery_save','dish_save','testimonial_save'].includes($('#crudAction').val())){
            const formData=new FormData(this);
            $.ajax({url:'../api/admin.php',method:'POST',data:formData,processData:false,contentType:false,dataType:'json'})
                .done(r=>{toast(r.message);location.reload();})
                .fail(x=>toast(x.responseJSON?.message||'Erreur',true));
            return;
        }
        const data=$(this).serializeArray().reduce((o,x)=>(o[x.name]=x.value,o),{});
        post(data).done(r=>{toast(r.message);location.reload();}).fail(x=>toast(x.responseJSON?.message||'Erreur',true));
    });

    $('.request-details').on('click',function(){
        const tr=$(this).closest('tr'),id=tr.data('request');
        alert('Demande ' + tr.find('td:first strong').text() + '. Utilisez WhatsApp pour obtenir les informations complémentaires.');
    });
});
