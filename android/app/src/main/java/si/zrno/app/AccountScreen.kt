package si.zrno.app

import androidx.core.view.isVisible
import si.zrno.app.databinding.AccountBinding

class AccountScreen(private val ui: AccountBinding, private val model: AccountModel) {
    init {
        with(ui) {
            login.setOnClickListener {
                model.login(email.text.toString().trim(), password.text.toString())
            }
            logout.setOnClickListener { model.logout() }
        }
    }

    fun render(state: AccountState) = with(ui) {
        val signedIn = state.name != null
        name.isVisible = signedIn
        name.text = state.name
        logout.isVisible = signedIn
        email.isVisible = !signedIn
        password.isVisible = !signedIn
        login.isVisible = !signedIn
        if (signedIn) {
            email.text.clear()
            password.text.clear()
        }
        for (index in 0 until root.childCount) {
            root.getChildAt(index).isEnabled = !state.busy
        }
    }
}
