package si.zrno.app

import android.widget.ArrayAdapter
import androidx.core.view.isVisible
import org.json.JSONObject
import si.zrno.app.databinding.AccountBinding

class AccountScreen(private val ui: AccountBinding, private val model: AccountModel) {
    private val fields = with(ui) {
        mapOf(
            "firstName" to firstName,
            "lastName" to lastName,
            "email" to profileEmail,
            "street" to street,
            "houseNumber" to houseNumber
        )
    }
    private var displayed: JSONObject? = null
    private var codes = emptyList<String>()

    init {
        with(ui) {
            login.setOnClickListener {
                model.login(email.text.toString().trim(), password.text.toString())
            }
            logout.setOnClickListener { model.logout() }
            edit.setOnClickListener { model.openForm(password = false) }
            change.setOnClickListener { model.openForm(password = true) }
            cancel.setOnClickListener { model.cancel() }
            save.setOnClickListener {
                val values = fields.mapValues { it.value.text.toString().trim() }
                val code = codes.getOrNull(postal.selectedItemPosition) ?: return@setOnClickListener
                model.saveProfile(values + ("postalCode" to code))
            }
            savePassword.setOnClickListener {
                model.savePassword(
                    current.text.toString(),
                    newPassword.text.toString(),
                    confirm.text.toString()
                )
            }
        }
    }

    fun rememberProfile() {
        if (!ui.save.isVisible || displayed !== model.state.value.profile) return
        val code = codes.getOrNull(ui.postal.selectedItemPosition) ?: return
        model.draft = fields.mapValues { it.value.text.toString() } + ("postalCode" to code)
    }

    private fun fillProfile(profile: JSONObject) = with(ui) {
        fields.forEach { (key, field) -> field.setText(model.draft?.get(key) ?: profile.getString(key)) }
        val posts = profile.getJSONArray("postalCodes")
        codes = List(posts.length()) { posts.getJSONObject(it).getString("code") }
        val labels = codes.mapIndexed { index, code ->
            "$code ${posts.getJSONObject(index).getString("city")}"
        }
        postal.adapter = ArrayAdapter(root.context, android.R.layout.simple_spinner_dropdown_item, labels)
        postal.setSelection(codes.indexOf(model.draft?.get("postalCode") ?: profile.getString("postalCode")))
    }

    fun render(state: AccountState) = with(ui) {
        val signedIn = state.name != null
        val menu = signedIn && state.profile == null
        val editing = state.profile != null && !state.changingPassword
        name.isVisible = signedIn
        name.text = state.name
        for (view in listOf(logout, edit, change, myOrders)) view.isVisible = menu
        for (view in listOf(email, password, login)) view.isVisible = !signedIn
        if (signedIn) {
            email.text.clear()
            password.text.clear()
        }
        for (field in fields.values) {
            field.isVisible = editing
            if (!editing) field.text.clear()
        }
        postal.isVisible = editing
        save.isVisible = editing
        cancel.isVisible = state.profile != null
        if (editing && displayed !== state.profile) fillProfile(requireNotNull(state.profile))
        displayed = state.profile
        for (field in listOf(current, newPassword, confirm)) {
            field.isVisible = state.changingPassword
            if (!state.changingPassword) field.text.clear()
        }
        savePassword.isVisible = state.changingPassword
        for (index in 0 until root.childCount) {
            root.getChildAt(index).isEnabled = !state.busy
        }
    }
}
