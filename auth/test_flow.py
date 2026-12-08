"""Run against a disposable, migrated database and a PHP server in log-mail mode."""

import argparse
import html
import http.cookiejar
import json
import re
import uuid
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import HTTPRedirectHandler, HTTPCookieProcessor, Request, build_opener


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class Client:
    def __init__(self, base):
        self.base = base.rstrip("/")
        self.cookies = http.cookiejar.CookieJar()
        self.opener = build_opener(NoRedirect(), HTTPCookieProcessor(self.cookies))

    def request(self, route, fields=None):
        data = urlencode(fields).encode() if fields is not None else None
        try:
            response = self.opener.open(Request(self.base + "/" + route.lstrip("/"), data), timeout=10)
        except HTTPError as error:
            response = error
        with response:
            return response.code, response.headers.get("Location"), response.read().decode(errors="replace")

    def submit(self, route, fields, csrf_route=None):
        _, _, body = self.request(csrf_route or route)
        csrf = re.search(r'name="csrf" value="([a-f0-9]+)"', body)
        assert csrf, (route, body[:200])
        return self.request(route, {**fields, "csrf": csrf[1]})


def redirect(result, route):
    assert result[:2] == (303, route), result[:2]


def contains(result, message, status=200):
    assert result[0] == status and message in result[2], (result[0], message, result[2][:200])


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("base")
    parser.add_argument("mail_log", type=Path)
    parser.add_argument("admin_username")
    parser.add_argument("admin_password")
    args = parser.parse_args()
    admin, employee, visitor = (Client(args.base) for _ in range(3))
    suffix = uuid.uuid4().hex[:10]
    username = "employee_" + suffix
    email = username + "@example.test"
    password = "initial office passphrase " + suffix
    replacement = "replacement office passphrase " + suffix

    def messages(recipient, subject):
        if not args.mail_log.exists():
            return []
        return [entry for entry in map(json.loads, args.mail_log.read_text(encoding="utf-8").splitlines())
                if entry["to"] == recipient and entry["subject"] == subject]

    def link(subject):
        message = messages(email, subject)[-1]
        url = urlsplit(html.unescape(re.search(r'href="([^"]+)"', message["html"])[1]))
        return url.path.rsplit("/", 1)[1] + "?" + url.query, url.query.split("=", 1)[1]

    redirect(visitor.request("dashboard_purchasing.php"), "login.php")
    redirect(visitor.request("get_barang_po.php"), "login.php")
    contains(visitor.request("login.php", {"username": username}), "Your form expired", 403)

    _, _, register = employee.request("register.php")
    department = re.search(r'<option value="(\d+)".*?>Purchasing</option>', register)[1]
    data = {"full_name": "Test Employee", "employee_id": "NIK-" + suffix, "username": username,
            "email": email, "department_id": department, "password": password, "confirm": password,
            "role": "admin", "can_manage_access": "1"}
    contains(employee.submit("register.php", {**data, "confirm": "different"}), "Passwords do not match")
    redirect(employee.submit("register.php", data), "account_pending.php")
    contains(visitor.submit("register.php", data), "already uses one or more")
    sign_in = {"username": username, "password": password, "remember": "1"}
    assert not messages(email, "Verify your email")
    redirect(employee.request("verify_email.php?token=legacy"), "account_pending.php")
    redirect(employee.submit("login.php", sign_in), "account_pending.php")
    redirect(employee.request("get_barang_po.php"), "login.php")

    redirect(admin.submit("login.php", {"username": args.admin_username, "password": args.admin_password}), "account_requests.php")
    _, _, listing = admin.request("account_requests.php?q=" + username)
    user_id = re.search(r'&amp;id=(\d+)', listing)[1]
    action = "account_requests.php?id=" + user_id
    contains(admin.submit(action, {"id": user_id, "intent": "approve", "role": "admin"}), "assigned role", 422)
    redirect(admin.submit(action, {"id": user_id, "intent": "approve", "role": "Purchasing"}), action)
    assert messages(email, "Account approved")
    contains(admin.request(action), "Account approve")
    redirect(employee.submit("login.php", {**sign_in, "username": email}), "dashboard_purchasing.php")
    contains(employee.request("account_requests.php"), "Access denied", 403)
    contains(employee.request("dashboard_warehouse.php"), "Access denied", 403)
    assert any(cookie.name == "controlpo_remember" for cookie in employee.cookies)

    redirect(visitor.submit("lupa_password.php", {"email": "unknown-" + email}), "check_email.php")
    contains(visitor.request("check_email.php"), "If an account exists with this email address")
    recovery = Client(args.base)
    redirect(recovery.submit("lupa_password.php", {"email": email}), "check_email.php")
    reset, token = link("Reset your password")
    redirect(recovery.submit("lupa_password.php", {"email": email}), "check_email.php")
    assert len(messages(email, "Reset your password")) == 1
    contains(recovery.submit("reset_password.php", {"token": token, "password": replacement, "confirm": replacement}, reset),
             "Password changed")
    contains(recovery.request(reset), "expired or has already been used")
    assert messages(email, "Your password was changed")
    redirect(employee.request("dashboard_purchasing.php"), "login.php?timeout=1")
    contains(employee.submit("login.php", sign_in), "username, email or password is incorrect")
    redirect(employee.submit("login.php", {**sign_in, "password": replacement}), "dashboard_purchasing.php")
    redirect(admin.submit(action, {"id": user_id, "intent": "suspend"}), action)
    redirect(employee.request("dashboard_purchasing.php"), "login.php?timeout=1")
    redirect(admin.submit(action, {"id": user_id, "intent": "activate"}), action)
    redirect(admin.submit(action, {"id": user_id, "intent": "permissions", "role": "Purchasing", "review": "1", "manage": "1"}), action)
    redirect(employee.submit("login.php", {**sign_in, "password": replacement}), "dashboard_purchasing.php")
    contains(employee.request("account_requests.php"), "Account requests")
    contains(employee.submit(action, {"id": user_id, "intent": "deactivate"}, "logout.php"), "You cannot change this account", 422)
    for cookie in list(employee.cookies):
        if cookie.name == "controlpo_session":
            employee.cookies.clear(cookie.domain, cookie.path, cookie.name)
    original = next(cookie.value for cookie in employee.cookies if cookie.name == "controlpo_remember")
    redirect(employee.request("login.php"), "dashboard_purchasing.php")
    assert next(cookie.value for cookie in employee.cookies if cookie.name == "controlpo_remember") != original
    redirect(employee.submit("logout.php", {}), "login.php?logout=1")
    redirect(employee.request("dashboard_purchasing.php"), "login.php")

    rejected_name = username + "_rejected"
    rejected_email = rejected_name + "@example.test"
    redirect(visitor.submit("register.php", {**data, "username": rejected_name, "email": rejected_email,
                                               "employee_id": data["employee_id"] + "-R"}), "account_pending.php")
    _, _, listing = admin.request("account_requests.php?q=" + rejected_name)
    rejected_id = re.search(r'&amp;id=(\d+)', listing)[1]
    rejected_action = "account_requests.php?id=" + rejected_id
    redirect(employee.submit("login.php", {**sign_in, "password": replacement}), "dashboard_purchasing.php")
    assert 'value="approve"' not in employee.request(rejected_action)[2]
    contains(employee.submit(rejected_action, {"id": rejected_id, "intent": "approve", "role": "Purchasing"},
                             "logout.php"), "Approval requires a superadmin", 422)
    redirect(admin.submit(rejected_action, {"id": rejected_id, "intent": "reject",
                                            "reason": "Employee record could not be verified."}), rejected_action)
    assert messages(rejected_email, "Account request rejected")
    contains(visitor.submit("login.php", {"username": rejected_name, "password": password}), "Your account cannot sign in")
    print("PASS: CSRF, internal access, registration, uniqueness, superadmin-only approval, authorization, "
          "login, remember cookie, reset, resend cooldown, reuse prevention, session revocation, role delegation, rotation, sign-out and rejection")


if __name__ == "__main__":
    main()
