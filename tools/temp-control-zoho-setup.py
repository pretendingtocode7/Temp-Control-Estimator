"""Exchange a Temp Control Self Client grant on macOS without printing credentials."""
import getpass
import json
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


opener = urllib.request.build_opener(NoRedirect)


def request(url, data=None, headers=None):
    req = urllib.request.Request(url, data=data, headers=headers or {})
    with opener.open(req, timeout=30) as response:
        return json.load(response)


def run():
    client = input("New Zoho Self Client ID: ").strip()
    secret = getpass.getpass("New client secret (hidden): ").strip()
    print("In Generate Code, choose Temp Control if prompted, then copy the new code.")
    code = getpass.getpass("Authorization code (hidden): ").strip()
    fields = dict(grant_type="authorization_code", code=code, client_id=client, client_secret=secret)
    tokens = request("https://accounts.zoho.com/oauth/v2/token", urllib.parse.urlencode(fields).encode())
    if not tokens.get("refresh_token") or not tokens.get("access_token"):
        sys.exit("Zoho did not issue both tokens. Check the code, expiry and client.")
    headers = {"Authorization": "Zoho-oauthtoken " + tokens["access_token"]}
    base = "https://www.zohoapis.com"
    orgs = request(base + "/books/v3/organizations", headers=headers)
    if not any(str(o.get("organization_id")) == "716062087" for o in orgs.get("organizations", [])):
        sys.exit("Could not verify the Temp Control Books organization. Stop before saving settings.")
    ids = set()
    page = 1
    while True:
        roster = request(base + "/crm/v7/users?type=ActiveUsers&fields=id,full_name,status&per_page=200&page=" + str(page), headers=headers)
        ids.update(u["id"] for u in roster["users"] if u.get("status") == "active")
        if roster["info"]["more_records"] is False:
            break
        page += 1
    if not {"4535824000090500001", "4535824000000272001"}.issubset(ids):
        sys.exit("Could not verify the Temp Control CRM staff list. Stop before saving settings.")
    subprocess.run(["/usr/bin/pbcopy"], input=tokens["refresh_token"], text=True, check=True)
    print("Verified Temp Control Books and CRM staff access. Paste the clipboard into Refresh Token now.")
    input("After pasting, press Return to clear the clipboard: ")
    subprocess.run(["/usr/bin/pbcopy"], input="", text=True, check=True)


if __name__ == "__main__":
    try:
        run()
    except urllib.error.HTTPError as error:
        sys.exit(f"Zoho returned HTTP {error.code}. Stop before saving settings.")
    except (OSError, ValueError, KeyError, subprocess.SubprocessError):
        sys.exit("Could not finish verification or copy the token. Stop before saving settings.")
