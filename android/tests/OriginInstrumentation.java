/* SPDX-License-Identifier: Apache-2.0 */
package com.appsvalle.tamfi.demo;
import android.app.Instrumentation;
import android.net.Uri;
import android.os.Bundle;

/** Tests the real same-origin router without opening a WebView or live connection. */
public final class OriginInstrumentation extends Instrumentation {
 private int passed;
 private void check(boolean value,String name){if(!value)throw new AssertionError(name);passed++;}
 @Override public void onCreate(Bundle args){super.onCreate(args);start();}
 @Override public void onStart(){Bundle result=new Bundle();try{
  String host=Uri.parse(BuildConfig.HOME).getHost();
  check(host.equals("example.invalid"),"CI uses the reserved fictional origin");
  check(MainActivity.own(Uri.parse("https://"+host+"/")),"Configured origin accepted");
  check(MainActivity.own(Uri.parse("https://"+host+"/members-directory/?sample=1")),"Same-origin navigation accepted");
  check(MainActivity.own(Uri.parse("https://"+host.toUpperCase(java.util.Locale.ROOT)+"/")),"Host comparison is case insensitive");
  check(MainActivity.own(Uri.parse("https://"+host+":443/")),"Standard HTTPS port accepted");
  check(!MainActivity.own(Uri.parse("http://"+host+"/")),"Cleartext origin refused");
  check(!MainActivity.own(Uri.parse("ftp://"+host+"/")),"Other scheme refused");
  check(!MainActivity.own(Uri.parse("https://"+host+":8080/")),"Unexpected port refused");
  check(!MainActivity.own(Uri.parse("https://"+host+".other.invalid/")),"Suffix spoof refused");
  check(!MainActivity.own(Uri.parse("https://sub."+host+"/")),"Other subdomain is external");
  check(!MainActivity.own(Uri.parse("https://other.invalid/")),"Foreign origin refused");
  check(!MainActivity.own(Uri.parse("/members-directory/")),"Relative URL is not a trusted absolute origin");
  check(!MainActivity.own(Uri.parse("https://")),"Missing host refused");
  result.putString("result",passed+" Android origin checks passed; no WebView or live requests");finish(0,result);
 }catch(Throwable error){result.putString("error",error.toString());finish(1,result);}}
}
