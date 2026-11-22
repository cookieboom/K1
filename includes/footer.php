        </main>
    </div>
    <dialog class="card modal" id="dialog-hapus" aria-labelledby="dialog-hapus-judul">
        <form class="stack" method="dialog">
            <span class="modal__ikon"><?php echo ikon('trash', 24); ?></span>
            <h2 id="dialog-hapus-judul">Hapus data?</h2>
            <p class="muted">"<strong data-dialog-nama></strong>" akan dihapus permanen dan tidak bisa dikembalikan.</p>
            <div class="row">
                <button class="btn" value="batal" autofocus>Batal</button>
                <button class="btn btn--danger" value="hapus">Hapus</button>
            </div>
        </form>
    </dialog>
    <script src="<?php echo $base; ?>assets/js/app.js"></script>
</body>
</html>
