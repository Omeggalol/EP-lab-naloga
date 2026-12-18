package si.zrno.app

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONException
import java.io.IOException

data class AccountState(
    val name: String? = AccountApi.firstName,
    val busy: Boolean = false,
    val message: String? = null,
    val notice: Int? = null
)

class AccountModel : ViewModel() {
    val state = MutableStateFlow(AccountState())

    fun login(email: String, password: String) = submit {
        AccountApi.login(email, password)
        AccountState()
    }

    fun logout() = submit {
        AccountApi.logout()
        AccountState()
    }

    private fun submit(action: () -> AccountState) {
        val previous = state.value
        if (previous.busy) return
        state.value = previous.copy(busy = true, message = null, notice = null)
        viewModelScope.launch {
            state.value = try {
                withContext(Dispatchers.IO) { action() }
            } catch (error: AccountError) {
                if (AccountApi.firstName == null && previous.name != null) {
                    AccountState(notice = R.string.expired)
                } else {
                    previous.copy(message = error.message, notice = null)
                }
            } catch (_: IOException) {
                previous.copy(message = null, notice = R.string.account_error)
            } catch (_: JSONException) {
                previous.copy(message = null, notice = R.string.account_error)
            }
        }
    }
}
