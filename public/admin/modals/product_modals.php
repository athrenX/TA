<!-- Modal Tambah Produk -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="addProductModalLabel">Tambah Produk Baru</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form id="addProductForm" enctype="multipart/form-data">
				<div class="modal-body">
					<div class="mb-3">
						<label for="productName" class="form-label">Nama Produk</label>
						<input type="text" class="form-control" id="productName" name="name" required>
					</div>
					<div class="mb-3">
						<label for="productDescription" class="form-label">Deskripsi</label>
						<textarea class="form-control" id="productDescription" name="description" required></textarea>
					</div>
					<div class="mb-3">
						<label for="productCategory" class="form-label">Kategori</label>
						<select class="form-select" id="productCategory" name="category_id" required>
							<?php foreach ($categories as $cat): ?>
								<option value="<?php echo $cat['id']; ?>"><?php echo displayData($cat['name']); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="mb-3">
						<label for="productPrice" class="form-label">Harga</label>
						<input type="number" class="form-control" id="productPrice" name="price" required>
					</div>
					<div class="mb-3">
						<label for="productStock" class="form-label">Stok</label>
						<input type="number" class="form-control" id="productStock" name="stock" required>
					</div>
					<div class="mb-3">
						<label for="productImage" class="form-label">Gambar Produk</label>
						<input type="file" class="form-control" id="productImage" name="image">
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-primary">Tambah Produk</button>
				</div>
			</form>
		</div>
	</div>
</div>
