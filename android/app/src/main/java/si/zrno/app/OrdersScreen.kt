package si.zrno.app

import android.widget.ArrayAdapter
import androidx.core.view.isVisible
import si.zrno.app.databinding.OrdersPageBinding

class OrdersScreen(
    private val ui: OrdersPageBinding,
    private val openOrder: (Long) -> Unit,
    refresh: () -> Unit
) {
    private val context = ui.root.context
    private var displayedOrders: List<OrderSummary>? = null

    init {
        ui.ordersRefresh.setOnClickListener { refresh() }
        ui.ordersList.setOnItemClickListener { _, _, position, _ ->
            displayedOrders?.getOrNull(position)?.let { openOrder(it.id) }
        }
    }

    fun render(state: ShopState, selectedId: Long?) = with(ui) {
        val order = state.order?.takeIf { it.summary.id == selectedId }
        val orders = state.orders
        ordersTitle.text = if (selectedId == null) {
            context.getString(R.string.orders)
        } else {
            context.getString(R.string.order_number, selectedId)
        }
        ordersRefresh.isEnabled = !state.busy
        ordersLoading.isVisible = state.busy
        val feedback = state.message ?: state.notice?.let { context.getString(it) }
            ?: context.getString(R.string.orders_empty).takeIf { orders?.isEmpty() == true && selectedId == null }
        ordersFeedback.text = feedback
        ordersFeedback.isVisible = feedback != null
        ordersList.isEnabled = !state.busy
        ordersList.isVisible = selectedId == null && !orders.isNullOrEmpty()
        if (displayedOrders !== orders) {
            displayedOrders = orders
            ordersList.adapter = ArrayAdapter(context, R.layout.order_row, orders.orEmpty().map {
                val number = context.getString(R.string.order_number, it.id)
                val total = context.getString(R.string.shop_total, euros(it.total))
                "$number\n${status(it)}\n$total"
            })
        }
        orderDetail.root.isVisible = order != null
        if (order != null) {
            orderDetail.render(order.delivery, order.items, order.summary.total, status(order.summary))
        }
    }

    private fun status(order: OrderSummary): String =
        context.getString(R.string.order_status_date, order.statusLabel, order.createdAt)
}
