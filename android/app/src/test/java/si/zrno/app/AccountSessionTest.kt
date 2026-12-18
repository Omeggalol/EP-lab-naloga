package si.zrno.app

import okhttp3.Cookie
import okhttp3.HttpUrl.Companion.toHttpUrl
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class AccountSessionTest {
    @Test
    fun sessionFollowsPasswordChangeAndLogout() {
        val url = "https://zrno.local/api/profile".toHttpUrl()
        fun receive(value: String) {
            val cookie = Cookie.parse(url, "ZRNOSESSID=$value; Path=/; Secure; HttpOnly")
            AccountApi.saveFromResponse(url, listOf(requireNotNull(cookie)))
        }

        receive("first")
        assertEquals("first", AccountApi.loadForRequest(url).single().value)
        receive("second")
        assertEquals("second", AccountApi.loadForRequest(url).single().value)
        assertTrue(AccountApi.loadForRequest("http://zrno.local/api/profile".toHttpUrl()).isEmpty())
        assertTrue(AccountApi.loadForRequest("https://example.org/".toHttpUrl()).isEmpty())
        receive("deleted; Max-Age=0")
        assertTrue(AccountApi.loadForRequest(url).isEmpty())
    }
}
