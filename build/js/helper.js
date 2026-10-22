function hideModal(id) {

    bootstrap.Modal.getInstance(
        document.getElementById(id)
    )?.hide();

}
function reloadPage(delay = 800) {

    setTimeout(() => location.reload(), delay);

}

function csrfToken() {
    return document.querySelector(
        'input[name="_csrf_token"]'
    )?.value ?? '';
}