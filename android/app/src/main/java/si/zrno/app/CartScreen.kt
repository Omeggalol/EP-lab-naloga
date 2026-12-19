package si.zrno.app

import android.view.LayoutInflater
import androidx.appcompat.app.AlertDialog
import androidx.core.view.isVisible
import com.google.android.material.dialog.MaterialAlertDialogBuilder
import si.zrno.app.databinding.PurchaseSummaryBinding
import si.zrno.app.databinding.CartItemBinding
import si.zrno.app.databinding.CartPageBinding

class CartScreen(private val ui: CartPageBinding, private val model: ShopModel) {
    private val context = ui.root.context
    private val inflater = LayoutInflater.from(context)
    private var displayed: Cart? = null
    private var preview: AlertDialog? = null
    private var displayedCheckout: Checkout? = null

    init {
        ui.cartRefresh.setOnClickListener { model.refreshCart() }
        ui.checkout.setOnClickListener { model.openCheckout() }
    }

    fun render(state: ShopState) = with(ui) {
        val cart = state.cart
        cartLoading.isVisible = state.busy
        cartRefresh.isEnabled = !state.busy
        checkout.isEnabled = !state.busy && cart?.canCheckout == true
        val feedback = state.message ?: state.notice?.let { context.getString(it) }
            ?: context.getString(R.string.cart_empty).takeIf { cart?.items?.isEmpty() == true }
        val orderNumber = state.orderNumber?.let { context.getString(R.string.order_placed, it) }
        cartFeedback.text = listOfNotNull(orderNumber, feedback).joinToString("\n")
        cartFeedback.isVisible = orderNumber != null || feedback != null
        renderCheckout(state.checkout, state.message)
        cartTotal.isVisible = cart != null
        cartTotal.text = cart?.let { context.getString(R.string.shop_total, euros(it.total)) }

        if (cart !== displayed) {
            displayed = cart
            cartItems.removeAllViews()
            cart?.items?.forEach { item ->
                val row = CartItemBinding.inflate(inflater, cartItems, true)
                row.itemName.text = context.getString(R.string.cart_item_name, item.name, item.weightGrams)
                row.itemAmount.text = context.getString(R.string.item_amount, item.quantity, euros(item.price))
                row.itemSubtotal.text = if (item.active) {
                    context.getString(R.string.item_subtotal, euros(item.subtotal))
                } else {
                    context.getString(R.string.unavailable_coffee)
                }
                row.decrease.isVisible = item.active
                row.increase.isVisible = item.active
                row.decrease.contentDescription = context.getString(R.string.decrease_quantity, item.name)
                row.increase.contentDescription = context.getString(R.string.increase_quantity, item.name)
                row.remove.contentDescription = context.getString(R.string.remove_coffee, item.name)
                row.decrease.setOnClickListener { model.setQuantity(item, item.quantity - 1) }
                row.increase.setOnClickListener { model.setQuantity(item, item.quantity + 1) }
                row.remove.setOnClickListener { model.remove(item) }
            }
        }
        cart?.items?.forEachIndexed { index, item ->
            val row = CartItemBinding.bind(cartItems.getChildAt(index))
            row.decrease.isEnabled = !state.busy && item.quantity > 1
            row.increase.isEnabled = !state.busy && item.quantity < ShopApi.MAX_QUANTITY
            row.remove.isEnabled = !state.busy
        }
    }
    fun dispose() {
        preview?.dismiss()
        preview = null
    }

    private fun renderCheckout(checkout: Checkout?, message: String?) {
        if (displayedCheckout === checkout) return
        displayedCheckout = checkout
        dispose()
        if (checkout == null) return
        val summary = PurchaseSummaryBinding.inflate(inflater)
        summary.render(checkout.delivery, checkout.items, checkout.total, message)
        preview = MaterialAlertDialogBuilder(context)
            .setTitle(R.string.checkout_title)
            .setView(summary.root)
            .setNegativeButton(R.string.cancel) { _, _ -> model.cancelCheckout() }
            .setPositiveButton(R.string.confirm_order) { _, _ -> model.confirmOrder(checkout) }
            .setOnCancelListener { model.cancelCheckout() }
            .show()
    }
}

internal fun PurchaseSummaryBinding.render(
    address: Delivery,
    items: List<PurchaseItem>,
    total: String,
    message: String? = null
) {
    val context = root.context
    summaryMessage.isVisible = message != null
    summaryMessage.text = message
    deliveryAddress.text = listOf(address.name, address.street, address.postalCity).joinToString("\n")
    purchaseItems.text = items.joinToString("\n\n") {
        val amount = context.getString(R.string.item_amount, it.quantity, euros(it.price))
        val subtotal = context.getString(R.string.item_subtotal, euros(it.subtotal))
        "${it.name}\n$amount\n$subtotal"
    }
    purchaseTotal.text = context.getString(R.string.shop_total, euros(total))
}

internal fun euros(value: String): String = value.replace('.', ',')
