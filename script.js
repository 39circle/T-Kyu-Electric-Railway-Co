function openPopup() {
    document.getElementById("popup").style.display = "flex";
}

function closePopup() {
    document.getElementById("popup").style.display = "none";
}

// ページ読み込み時に実行する処理があればここに記述
document.addEventListener('DOMContentLoaded', () => {
    console.log("サイトが読み込まれました。");
});