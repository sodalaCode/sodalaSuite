/**
 * Manages the values of the hidden form inputs storing the XsrfToken.
 *
 * @author  Tim Duesterhus
 * @copyright 2001-2022 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since 5.5
 */

import { getXsrfToken } from "../Core";
import { wheneverFirstSeen } from "../Helper/Selector";

function isInput(node: Node): node is HTMLInputElement {
  return node.nodeName === "INPUT";
}

export function setup(): void {
  wheneverFirstSeen(".xsrfTokenInput", (node) => {
    if (!isInput(node)) {
      return;
    }

    node.value = getXsrfToken();
    node.classList.add("xsrfTokenInputHandled");
  });

  // The token is renewed by a login that could have taken place in another tab after
  // this page was loaded.
  document.addEventListener(
    "submit",
    (event) => {
      const token = getXsrfToken();
      (event.target as HTMLFormElement).querySelectorAll<HTMLInputElement>("input.xsrfTokenInput").forEach((input) => {
        input.value = token;
      });
    },
    { capture: true },
  );
}
