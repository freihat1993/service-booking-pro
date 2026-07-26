<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="sbp-admin-section" id="sbp-categories-section">
    <div class="sbp-admin-section__header">
        <h2 class="sbp-admin-section__title">
            <i class="fas fa-layer-group" aria-hidden="true"></i>
            <?php esc_html_e( 'Service Categories', 'service-booking-pro' ); ?>
        </h2>
    </div>
    <p class="sbp-admin-help"><?php esc_html_e( 'Select a category on the left to edit its Sub Categories and Bundles.', 'service-booking-pro' ); ?></p>

    <div class="sbp-cats-layout">
        <div class="sbp-cats-nav">
            <button type="button" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-add-category">
                <i class="fas fa-plus" aria-hidden="true"></i>
                <?php esc_html_e( 'Add New Category', 'service-booking-pro' ); ?>
            </button>
            <div class="sbp-cats-nav__list" id="sbp-cats-nav-list"></div>
        </div>
        <div id="sbp-categories-list" class="sbp-cats-content"></div>
    </div>

    <!-- ── Icon Picker Modal ───────────────────────────────────────── -->
    <div class="sbp-icon-modal" id="sbp-icon-modal" style="display:none;"
         role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Select Icon', 'service-booking-pro' ); ?>">
        <div class="sbp-icon-modal__overlay" id="sbp-icon-modal-overlay"></div>
        <div class="sbp-icon-modal__dialog">
            <div class="sbp-icon-modal__header">
                <h3><?php esc_html_e( 'Select an Icon', 'service-booking-pro' ); ?></h3>
                <button type="button" class="sbp-icon-modal__close" id="sbp-icon-modal-close">
                    <i class="fas fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="sbp-icon-modal__search">
                <input type="text" id="sbp-icon-search" class="sbp-admin-input"
                       placeholder="<?php esc_attr_e( 'Search icons…', 'service-booking-pro' ); ?>">
            </div>
            <div class="sbp-icon-modal__grid" id="sbp-icon-grid"></div>
        </div>
    </div>

    <!-- ══ TEMPLATES (hidden, cloned by JS) ══════════════════════════ -->

    <!-- Category Card -->
    <template id="sbp-tmpl-category">
        <div class="sbp-cat-card" data-cat-id="__CID__">
            <div class="sbp-cat-card__header">
                <div class="sbp-cat-card__drag-handle" title="Drag to reorder">
                    <i class="fas fa-grip-vertical" aria-hidden="true"></i>
                </div>
                <div class="sbp-cat-card__info">
                    <!-- Icon picker trigger -->
                    <button type="button" class="sbp-icon-trigger" title="<?php esc_attr_e( 'Pick icon', 'service-booking-pro' ); ?>">
                        <i class="fas fa-image sbp-icon-preview"></i>
                    </button>
                    <input type="hidden" class="sbp-icon-val" name="categories[__IDX__][icon]" value="">
                    <input type="hidden" name="categories[__IDX__][id]" class="sbp-cat-id-val" value="__CID__">
                    <input type="text" class="sbp-admin-input sbp-cat-name"
                           name="categories[__IDX__][name]" value=""
                           placeholder="<?php esc_attr_e( 'Category Name', 'service-booking-pro' ); ?>" required>
                </div>
                <div class="sbp-cat-card__controls">
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Show title on frontend', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-cat-show-title" name="categories[__IDX__][show_title]" value="1" checked>
                        <span class="sbp-toggle__track"></span>
                        <span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Title', 'service-booking-pro' ); ?></span>
                    </label>
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Active', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-cat-active" name="categories[__IDX__][active]" value="1" checked>
                        <span class="sbp-toggle__track"></span>
                        <span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Active', 'service-booking-pro' ); ?></span>
                    </label>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-cat-delete">
                        <i class="fas fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="sbp-cat-card__body">
                <div class="sbp-inner-tabs">
                    <button type="button" class="sbp-inner-tab sbp-inner-tab--active" data-inner="subcats"><i class="fas fa-sitemap" aria-hidden="true"></i> <?php esc_html_e( 'Sub Categories', 'service-booking-pro' ); ?></button>
                    <button type="button" class="sbp-inner-tab" data-inner="bundles"><i class="fas fa-box" aria-hidden="true"></i> <?php esc_html_e( 'Bundles', 'service-booking-pro' ); ?></button>
                </div>
                <div class="sbp-inner-panel" data-inner="subcats">
                    <div class="sbp-cat-section">
                        <div class="sbp-cat-section__header">
                            <h4><i class="fas fa-sitemap" aria-hidden="true"></i> <?php esc_html_e( 'Sub Categories', 'service-booking-pro' ); ?></h4>
                            <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-subcat">
                                <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Sub Category', 'service-booking-pro' ); ?>
                            </button>
                        </div>
                        <p class="sbp-admin-help"><?php esc_html_e( 'Each sub-category becomes a sub-tab under this category. Add its Packages and Extra Services inside.', 'service-booking-pro' ); ?></p>
                        <div class="sbp-subcats-nav"></div>
                        <div class="sbp-subcats-list"></div>
                    </div>
                </div>
                <div class="sbp-inner-panel" data-inner="bundles" style="display:none;">
                    <div class="sbp-cat-section">
                        <div class="sbp-cat-section__header">
                            <h4><i class="fas fa-box" aria-hidden="true"></i> <?php esc_html_e( 'Bundles', 'service-booking-pro' ); ?></h4>
                            <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-bndgroup">
                                <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Bundle Group', 'service-booking-pro' ); ?>
                            </button>
                        </div>
                        <p class="sbp-admin-help"><?php esc_html_e( 'Shown on the Bundles step. Customers pick one bundle per group.', 'service-booking-pro' ); ?></p>
                        <div class="sbp-bndgroups-nav"></div>
                        <div class="sbp-bndgroups-list"></div>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Sub Category Card -->
    <template id="sbp-tmpl-subcategory">
        <div class="sbp-subcat-card" data-subcat-id="">
            <div class="sbp-subcat-card__header">
                <div class="sbp-subcat-card__drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical" aria-hidden="true"></i></div>
                <input type="text" class="sbp-admin-input sbp-subcat-name" placeholder="<?php esc_attr_e( 'Sub Category Name', 'service-booking-pro' ); ?>">
                <div class="sbp-subcat-card__controls">
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Show title on frontend', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-subcat-show-title" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Title', 'service-booking-pro' ); ?></span>
                    </label>
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Active', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-subcat-active" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Active', 'service-booking-pro' ); ?></span>
                    </label>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--ghost sbp-subcat-toggle-body"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-subcat-delete"><i class="fas fa-trash" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="sbp-subcat-card__body">
                <!-- Packages (grouped) -->
                <div class="sbp-cat-section">
                    <div class="sbp-cat-section__header">
                        <h4><i class="fas fa-box-open" aria-hidden="true"></i> <?php esc_html_e( 'Packages', 'service-booking-pro' ); ?></h4>
                        <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-pkggroup">
                            <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Package Group', 'service-booking-pro' ); ?>
                        </button>
                    </div>
                    <div class="sbp-pkggroups-nav"></div>
                    <div class="sbp-pkggroups-list"></div>
                </div>
                <!-- Extra Groups -->
                <div class="sbp-cat-section">
                    <div class="sbp-cat-section__header">
                        <h4><i class="fas fa-list-check" aria-hidden="true"></i> <?php esc_html_e( 'Extra Service Groups', 'service-booking-pro' ); ?></h4>
                        <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-extra-group">
                            <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Group', 'service-booking-pro' ); ?>
                        </button>
                    </div>
                    <div class="sbp-extra-groups-list"></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Package Card -->

    <template id="sbp-tmpl-package">
        <div class="sbp-package-card" data-pkg-id="">
            <div class="sbp-package-card__header">
                <div class="sbp-package-card__drag-handle"><i class="fas fa-grip-vertical" aria-hidden="true"></i></div>
                <span class="sbp-package-card__title"><?php esc_html_e( 'Package', 'service-booking-pro' ); ?></span>
                <div class="sbp-package-card__controls">
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Active', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-pkg-active" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Active', 'service-booking-pro' ); ?></span>
                    </label>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--ghost sbp-pkg-toggle-body">
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-pkg-delete">
                        <i class="fas fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="sbp-package-card__body" style="display:none;">
                <div class="sbp-form-grid sbp-form-grid--2">
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Package Name', 'service-booking-pro' ); ?></label>
                        <input type="text" class="sbp-admin-input sbp-pkg-name" placeholder="<?php esc_attr_e( 'e.g. Basic Plan', 'service-booking-pro' ); ?>">
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'One-Off Price', 'service-booking-pro' ); ?></label>
                        <input type="number" class="sbp-admin-input sbp-pkg-price" step="0.01" min="0" placeholder="0.00">
                        <div class="sbp-save-row">
                            <select class="sbp-admin-select sbp-pkg-price-mode"><option value="default"><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></option><option value="save"><?php esc_html_e( 'Save', 'service-booking-pro' ); ?></option></select>
                            <input type="number" class="sbp-admin-input sbp-pkg-price-orig" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Original price', 'service-booking-pro' ); ?>">
                        </div>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Monthly Price (/mo)', 'service-booking-pro' ); ?></label>
                        <input type="number" class="sbp-admin-input sbp-pkg-price-monthly" step="0.01" min="0" placeholder="<?php esc_attr_e( 'empty = none', 'service-booking-pro' ); ?>">
                        <div class="sbp-save-row">
                            <select class="sbp-admin-select sbp-pkg-price-monthly-mode"><option value="default"><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></option><option value="save"><?php esc_html_e( 'Save', 'service-booking-pro' ); ?></option></select>
                            <input type="number" class="sbp-admin-input sbp-pkg-price-monthly-orig" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Original price', 'service-booking-pro' ); ?>">
                        </div>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Annual', 'service-booking-pro' ); ?></label>
                        <div style="display:flex; gap:6px;">
                            <input type="number" class="sbp-admin-input sbp-pkg-price-recurring" step="0.01" min="0" placeholder="<?php esc_attr_e( 'empty = none', 'service-booking-pro' ); ?>">
                            <select class="sbp-admin-select sbp-pkg-recurring-suffix" style="width:auto;"><option value="/mo">/mo</option><option value="/yr">/yr</option></select>
                        </div>
                        <div class="sbp-save-row">
                            <select class="sbp-admin-select sbp-pkg-price-recurring-mode"><option value="default"><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></option><option value="save"><?php esc_html_e( 'Save', 'service-booking-pro' ); ?></option></select>
                            <input type="number" class="sbp-admin-input sbp-pkg-price-recurring-orig" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Original price', 'service-booking-pro' ); ?>">
                        </div>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Badge', 'service-booking-pro' ); ?></label>
                        <input type="text" class="sbp-admin-input sbp-pkg-badge" placeholder="<?php esc_attr_e( 'e.g. Popular', 'service-booking-pro' ); ?>">
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Description', 'service-booking-pro' ); ?></label>
                        <input type="text" class="sbp-admin-input sbp-pkg-description" placeholder="<?php esc_attr_e( 'Short description', 'service-booking-pro' ); ?>">
                    </div>
                </div>
                <div class="sbp-admin-field">
                    <label class="sbp-admin-label"><?php esc_html_e( 'Features (one per line)', 'service-booking-pro' ); ?></label>
                    <textarea class="sbp-admin-textarea sbp-pkg-features" rows="4"
                              placeholder="<?php esc_attr_e( "Feature 1\nFeature 2\nFeature 3", 'service-booking-pro' ); ?>"></textarea>
                </div>
                <div class="sbp-admin-field">
                    <div class="sbp-cat-section__header">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Line Items (name + price)', 'service-booking-pro' ); ?></label>
                        <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-subitem">
                            <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Item', 'service-booking-pro' ); ?>
                        </button>
                    </div>
                    <div class="sbp-subitems-list"></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Package Group Card -->
    <template id="sbp-tmpl-pkggroup">
        <div class="sbp-pkggroup-card" data-pg-id="">
            <div class="sbp-pkggroup-card__header">
                <input type="text" class="sbp-admin-input sbp-pg-name" placeholder="<?php esc_attr_e( 'Package Group Name', 'service-booking-pro' ); ?>">
                <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-package">
                    <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Package', 'service-booking-pro' ); ?>
                </button>
                <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-pg-delete">
                    <i class="fas fa-trash" aria-hidden="true"></i>
                </button>
            </div>
            <div class="sbp-packages-list"></div>
        </div>
    </template>

    <!-- Bundle Group Card -->
    <template id="sbp-tmpl-bndgroup">
        <div class="sbp-bndgroup-card" data-bg-id="">
            <div class="sbp-bndgroup-card__header">
                <input type="text" class="sbp-admin-input sbp-bg-name" placeholder="<?php esc_attr_e( 'Bundle Group Name', 'service-booking-pro' ); ?>">
                <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-bundle">
                    <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Bundle', 'service-booking-pro' ); ?>
                </button>
                <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-bg-delete">
                    <i class="fas fa-trash" aria-hidden="true"></i>
                </button>
            </div>
            <div class="sbp-bundles-list"></div>
        </div>
    </template>

    <!-- Bundle Card -->
    <template id="sbp-tmpl-bundle">
        <div class="sbp-bundle-card sbp-package-card" data-bnd-id="">
            <div class="sbp-package-card__header">
                <div class="sbp-package-card__drag-handle"><i class="fas fa-grip-vertical" aria-hidden="true"></i></div>
                <span class="sbp-package-card__title"><?php esc_html_e( 'Bundle', 'service-booking-pro' ); ?></span>
                <div class="sbp-package-card__controls">
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Active', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-bnd-active" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Active', 'service-booking-pro' ); ?></span>
                    </label>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--ghost sbp-bnd-toggle-body"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-bnd-delete"><i class="fas fa-trash" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="sbp-package-card__body" style="display:none;">
                <div class="sbp-form-grid sbp-form-grid--2">
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Bundle Name', 'service-booking-pro' ); ?></label>
                        <input type="text" class="sbp-admin-input sbp-bnd-name" placeholder="<?php esc_attr_e( 'e.g. Starter Bundle', 'service-booking-pro' ); ?>">
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'One-Off Price', 'service-booking-pro' ); ?></label>
                        <input type="number" class="sbp-admin-input sbp-bnd-price" step="0.01" min="0" placeholder="0.00">
                        <div class="sbp-save-row">
                            <select class="sbp-admin-select sbp-bnd-price-mode"><option value="default"><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></option><option value="save"><?php esc_html_e( 'Save', 'service-booking-pro' ); ?></option></select>
                            <input type="number" class="sbp-admin-input sbp-bnd-price-orig" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Original price', 'service-booking-pro' ); ?>">
                        </div>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Monthly Price (/mo)', 'service-booking-pro' ); ?></label>
                        <input type="number" class="sbp-admin-input sbp-bnd-price-monthly" step="0.01" min="0" placeholder="<?php esc_attr_e( 'empty = none', 'service-booking-pro' ); ?>">
                        <div class="sbp-save-row">
                            <select class="sbp-admin-select sbp-bnd-price-monthly-mode"><option value="default"><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></option><option value="save"><?php esc_html_e( 'Save', 'service-booking-pro' ); ?></option></select>
                            <input type="number" class="sbp-admin-input sbp-bnd-price-monthly-orig" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Original price', 'service-booking-pro' ); ?>">
                        </div>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Annual', 'service-booking-pro' ); ?></label>
                        <div style="display:flex; gap:6px;">
                            <input type="number" class="sbp-admin-input sbp-bnd-price-recurring" step="0.01" min="0" placeholder="<?php esc_attr_e( 'empty = none', 'service-booking-pro' ); ?>">
                            <select class="sbp-admin-select sbp-bnd-recurring-suffix" style="width:auto;"><option value="/mo">/mo</option><option value="/yr">/yr</option></select>
                        </div>
                        <div class="sbp-save-row">
                            <select class="sbp-admin-select sbp-bnd-price-recurring-mode"><option value="default"><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></option><option value="save"><?php esc_html_e( 'Save', 'service-booking-pro' ); ?></option></select>
                            <input type="number" class="sbp-admin-input sbp-bnd-price-recurring-orig" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Original price', 'service-booking-pro' ); ?>">
                        </div>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Badge', 'service-booking-pro' ); ?></label>
                        <input type="text" class="sbp-admin-input sbp-bnd-badge" placeholder="<?php esc_attr_e( 'e.g. Popular', 'service-booking-pro' ); ?>">
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Description', 'service-booking-pro' ); ?></label>
                        <input type="text" class="sbp-admin-input sbp-bnd-description" placeholder="<?php esc_attr_e( 'Short description', 'service-booking-pro' ); ?>">
                    </div>
                </div>
                <div class="sbp-admin-field">
                    <label class="sbp-admin-label"><?php esc_html_e( 'Features (one per line)', 'service-booking-pro' ); ?></label>
                    <textarea class="sbp-admin-textarea sbp-bnd-features" rows="4" placeholder="<?php esc_attr_e( "Feature 1\nFeature 2", 'service-booking-pro' ); ?>"></textarea>
                </div>
                <div class="sbp-admin-field">
                    <div class="sbp-cat-section__header">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Line Items (name + price)', 'service-booking-pro' ); ?></label>
                        <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-subitem">
                            <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Item', 'service-booking-pro' ); ?>
                        </button>
                    </div>
                    <div class="sbp-subitems-list"></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Extra Group Card -->

    <template id="sbp-tmpl-extra-group">
        <div class="sbp-extra-group-card" data-grp-id="">
            <div class="sbp-extra-group-card__header">
                <div class="sbp-extra-group-card__drag-handle"><i class="fas fa-grip-vertical" aria-hidden="true"></i></div>
                <button type="button" class="sbp-icon-trigger" title="<?php esc_attr_e( 'Pick icon', 'service-booking-pro' ); ?>">
                    <i class="fas fa-folder sbp-icon-preview"></i>
                </button>
                <input type="hidden" class="sbp-icon-val" value="">
                <input type="text" class="sbp-admin-input sbp-grp-name" placeholder="<?php esc_attr_e( 'Group Name', 'service-booking-pro' ); ?>">
                <div class="sbp-extra-group-card__controls">
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Show group title on frontend', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-grp-show-title" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Title', 'service-booking-pro' ); ?></span>
                    </label>
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Active', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-grp-active" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Active', 'service-booking-pro' ); ?></span>
                    </label>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--ghost sbp-grp-toggle-body">
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-grp-delete">
                        <i class="fas fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="sbp-extra-group-card__body" style="display:none;">
                <div class="sbp-grp-section">
                    <div class="sbp-cat-section__header">
                        <h5><?php esc_html_e( 'Service Categories', 'service-booking-pro' ); ?></h5>
                        <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-sub-cat">
                            <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Category', 'service-booking-pro' ); ?>
                        </button>
                    </div>
                    <div class="sbp-sub-cats-list"></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Sub-category Card -->
    <template id="sbp-tmpl-sub-cat">
        <div class="sbp-sub-cat-card">
            <div class="sbp-sub-cat-card__header">
                <div class="sbp-sub-cat-card__drag-handle"><i class="fas fa-grip-vertical" aria-hidden="true"></i></div>
                <input type="text" class="sbp-admin-input sbp-sc-name" placeholder="<?php esc_attr_e( 'Category Name', 'service-booking-pro' ); ?>">
                <div class="sbp-sub-cat-card__controls">
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Show category title on frontend', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-sc-show-title" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Title', 'service-booking-pro' ); ?></span>
                    </label>
                    <label class="sbp-toggle sbp-toggle--labeled" title="<?php esc_attr_e( 'Active', 'service-booking-pro' ); ?>">
                        <input type="checkbox" class="sbp-toggle__input sbp-sc-active" value="1" checked>
                        <span class="sbp-toggle__track"></span><span class="sbp-toggle__thumb"></span>
                        <span class="sbp-toggle__label"><?php esc_html_e( 'Active', 'service-booking-pro' ); ?></span>
                    </label>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--ghost sbp-sc-toggle-body">
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-sc-delete">
                        <i class="fas fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="sbp-sub-cat-card__body" style="display:none;">
                <div class="sbp-sc-section__header">
                    <h6><?php esc_html_e( 'Sub-services', 'service-booking-pro' ); ?></h6>
                    <button type="button" class="sbp-admin-btn sbp-admin-btn--sm sbp-add-subservice">
                        <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Add Sub-service', 'service-booking-pro' ); ?>
                    </button>
                </div>
                <div class="sbp-subservices-list"></div>
            </div>
        </div>
    </template>

    <!-- Sub-service Row -->
    <template id="sbp-tmpl-subservice">
        <div class="sbp-subservice-row">
            <div class="sbp-subservice-row__drag-handle"><i class="fas fa-grip-dots-vertical" aria-hidden="true"></i></div>
            <input type="text" class="sbp-admin-input sbp-ss-name" placeholder="<?php esc_attr_e( 'Sub-service Name', 'service-booking-pro' ); ?>">
            <input type="number" class="sbp-admin-input sbp-ss-price" step="0.01" min="0" placeholder="<?php esc_attr_e( 'One-Off', 'service-booking-pro' ); ?>">
            <select class="sbp-admin-select sbp-ss-price-label" style="width:auto;">
                <option value="One-Off"><?php esc_html_e( 'One-Off', 'service-booking-pro' ); ?></option>
                <option value="Per Hour"><?php esc_html_e( 'Per Hour', 'service-booking-pro' ); ?></option>
                <option value="Per Word"><?php esc_html_e( 'Per Word', 'service-booking-pro' ); ?></option>
            </select>
            <input type="number" class="sbp-admin-input sbp-ss-price-monthly" step="0.01" min="0" placeholder="<?php esc_attr_e( '/mo', 'service-booking-pro' ); ?>">
            <select class="sbp-admin-select sbp-ss-price-monthly-label" style="width:auto;">
                <option value="Monthly"><?php esc_html_e( 'Monthly', 'service-booking-pro' ); ?></option>
                <option value="Half Day"><?php esc_html_e( 'Half Day', 'service-booking-pro' ); ?></option>
                <option value="Per Page"><?php esc_html_e( 'Per Page', 'service-booking-pro' ); ?></option>
            </select>
            <input type="number" class="sbp-admin-input sbp-ss-price-recurring" step="0.01" min="0" placeholder="<?php esc_attr_e( 'Annual', 'service-booking-pro' ); ?>">
            <select class="sbp-admin-select sbp-ss-price-recurring-label" style="width:auto;">
                <option value="Annual"><?php esc_html_e( 'Annual', 'service-booking-pro' ); ?></option>
                <option value="Full Day"><?php esc_html_e( 'Full Day', 'service-booking-pro' ); ?></option>
                <option value="bulk"><?php esc_html_e( 'bulk', 'service-booking-pro' ); ?></option>
            </select>
            <select class="sbp-admin-select sbp-ss-recurring-suffix" style="width:auto;"><option value="/mo">/mo</option><option value="/yr">/yr</option><option value="none">none</option></select>
            <select class="sbp-admin-select sbp-ss-type">
                <option value="checkbox"><?php esc_html_e( 'Checkbox', 'service-booking-pro' ); ?></option>
                <option value="quantity"><?php esc_html_e( 'Quantity', 'service-booking-pro' ); ?></option>
            </select>
            <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-ss-delete">
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
            <textarea class="sbp-admin-input sbp-ss-desc" rows="2" placeholder="<?php esc_attr_e( 'Features (one per line)', 'service-booking-pro' ); ?>"></textarea>
        </div>
    </template>
</div>

<div class="sbp-admin-form-footer">
    <button type="button" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-save-categories">
        <i class="fas fa-floppy-disk" aria-hidden="true"></i>
        <?php esc_html_e( 'Save Categories', 'service-booking-pro' ); ?>
    </button>
</div>
