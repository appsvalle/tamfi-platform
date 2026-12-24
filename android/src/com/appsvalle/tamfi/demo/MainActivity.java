/* SPDX-License-Identifier: Apache-2.0 */
package com.appsvalle.tamfi.demo;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.*;
import android.graphics.Color;
import android.net.Uri;
import android.net.http.SslError;
import android.os.*;
import android.webkit.*;
import android.widget.*;
import android.view.*;
import java.io.*;
import java.net.URL;
import java.net.HttpURLConnection;
import java.util.concurrent.*;

/** TAMFI's live website and existing WordPress permissions, with native upload/download support. */
public final class MainActivity extends Activity {
 private static final String HOME=BuildConfig.HOME, ADMIN=HOME+"wp-admin/";
 private static final int PICK_FILE=11, SAVE_FILE=12, GREEN=0xff155629;
 private WebView web;
 private TextView status;
 private ProgressBar progress;
 private ValueCallback<Uri[]> upload;
 private String downloadUrl, downloadCookie;
 private final ExecutorService io=Executors.newSingleThreadExecutor();

 @Override public void onCreate(Bundle state) {
  super.onCreate(state);
  LinearLayout root=new LinearLayout(this);root.setOrientation(1);root.setBackgroundColor(Color.WHITE);
  root.setOnApplyWindowInsetsListener((v,i)->{v.setPadding(i.getSystemWindowInsetLeft(),i.getSystemWindowInsetTop(),i.getSystemWindowInsetRight(),i.getSystemWindowInsetBottom());return i;});
  LinearLayout brand=new LinearLayout(this);brand.setGravity(Gravity.CENTER_VERTICAL);brand.setPadding(dp(12),dp(5),dp(12),dp(5));
  ImageView logo=new ImageView(this);logo.setImageResource(R.drawable.tamfi_logo);logo.setContentDescription("AppsValle demonstration mark");logo.setAdjustViewBounds(true);brand.addView(logo,new LinearLayout.LayoutParams(dp(104),dp(56)));
  TextView title=new TextView(this);title.setText("TAMFI\nMembers and website");title.setTextColor(GREEN);title.setTextSize(16);brand.addView(title,new LinearLayout.LayoutParams(0,-2,1));
  Button more=new Button(this);more.setText("More");more.setAllCaps(false);more.setOnClickListener(v->menu());brand.addView(more);root.addView(brand);
  LinearLayout nav=new LinearLayout(this);button(nav,"Home",HOME);button(nav,"Members",HOME+"members-directory/");button(nav,"Staff sign-in",ADMIN);root.addView(nav);
  progress=new ProgressBar(this,null,android.R.attr.progressBarStyleHorizontal);progress.setMax(100);root.addView(progress,new LinearLayout.LayoutParams(-1,dp(3)));
  status=new TextView(this);status.setTextSize(12);status.setTextColor(GREEN);status.setPadding(dp(10),dp(3),dp(10),dp(3));root.addView(status);
  web=new WebView(this);root.addView(web,new LinearLayout.LayoutParams(-1,0,1));setContentView(root);
  WebSettings settings=web.getSettings();settings.setJavaScriptEnabled(true);settings.setDomStorageEnabled(true);settings.setAllowFileAccess(false);settings.setAllowContentAccess(true);settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);settings.setSafeBrowsingEnabled(true);settings.setSupportMultipleWindows(true);settings.setJavaScriptCanOpenWindowsAutomatically(false);
  WebView.setWebContentsDebuggingEnabled(false);
  CookieManager.getInstance().setAcceptCookie(true);CookieManager.getInstance().setAcceptThirdPartyCookies(web,false);
  web.setWebViewClient(new WebViewClient(){
   @Override public boolean shouldOverrideUrlLoading(WebView v,WebResourceRequest r){return route(r.getUrl());}
   @Override public void onPageStarted(WebView v,String u,android.graphics.Bitmap icon){status.setText(own(Uri.parse(u))?"Secure connection to configured site":"Loading…");progress.setVisibility(View.VISIBLE);}
   @Override public void onPageFinished(WebView v,String u){progress.setVisibility(View.GONE);CookieManager.getInstance().flush();}
   @Override public void onReceivedError(WebView v,WebResourceRequest r,WebResourceError e){if(r.isForMainFrame()){status.setText("Could not load this page. Check your connection, then use More → Refresh.");progress.setVisibility(View.GONE);}}
   @Override public void onReceivedHttpError(WebView v,WebResourceRequest r,WebResourceResponse e){if(r.isForMainFrame()&&e.getStatusCode()>=500)status.setText("TAMFI is temporarily unavailable. Try Refresh shortly.");}
   @Override public void onReceivedSslError(WebView v,SslErrorHandler h,SslError e){h.cancel();status.setText("Secure connection could not be verified. Please contact TAMFI support.");}
  });
  web.setWebChromeClient(new WebChromeClient(){
   @Override public void onProgressChanged(WebView v,int n){progress.setProgress(n);}
   @Override public boolean onShowFileChooser(WebView v,ValueCallback<Uri[]> cb,FileChooserParams params){
    if(upload!=null)upload.onReceiveValue(null);upload=cb;
    try{Intent pick=params.createIntent();pick.addCategory(Intent.CATEGORY_OPENABLE);startActivityForResult(pick,PICK_FILE);return true;}
    catch(ActivityNotFoundException e){upload.onReceiveValue(null);upload=null;toast("No file picker is available on this phone.");return false;}
   }
   @Override public boolean onCreateWindow(WebView v,boolean dialog,boolean gesture,Message message){
    if(!gesture)return false;
    WebView child=new WebView(MainActivity.this);
    child.setWebViewClient(new WebViewClient(){@Override public boolean shouldOverrideUrlLoading(WebView target,WebResourceRequest r){Uri u=r.getUrl();if(own(u))web.loadUrl(u.toString());else external(u);child.destroy();return true;}});
    ((WebView.WebViewTransport)message.obj).setWebView(child);message.sendToTarget();return true;
   }
   @Override public boolean onJsBeforeUnload(WebView v,String u,String message,JsResult result){new AlertDialog.Builder(MainActivity.this).setTitle("Leave this page?").setMessage("Unsaved changes may be lost.").setPositiveButton("Leave",(d,n)->result.confirm()).setNegativeButton("Stay",(d,n)->result.cancel()).setOnCancelListener(d->result.cancel()).show();return true;}
  });
  web.setDownloadListener((url,agent,disposition,mime,length)->saveDownload(url,disposition,mime));
  if(state==null||web.restoreState(state)==null)web.loadUrl(HOME);
 }
 private void button(LinearLayout row,String label,String url){Button b=new Button(this);b.setText(label);b.setAllCaps(false);b.setTextSize(13);b.setTextColor(GREEN);b.setOnClickListener(v->web.loadUrl(url));row.addView(b,new LinearLayout.LayoutParams(0,-2,1));}
 static boolean own(Uri u){return "https".equalsIgnoreCase(u.getScheme())&&Uri.parse(HOME).getHost().equalsIgnoreCase(u.getHost())&&(u.getPort()==-1||u.getPort()==443);}
 private boolean route(Uri u){if(own(u))return false;external(u);return true;}
 private void external(Uri u){String scheme=u.getScheme();if(!"https".equalsIgnoreCase(scheme)&&!"mailto".equalsIgnoreCase(scheme)&&!"tel".equalsIgnoreCase(scheme)){toast("This link cannot be opened securely.");return;}try{startActivity(new Intent(Intent.ACTION_VIEW,u));}catch(ActivityNotFoundException e){toast("No app is available to open this link.");}}
 private void menu(){new AlertDialog.Builder(this).setTitle("TAMFI").setItems(new String[]{"Refresh","Open this page in browser","Share public page","Sign-in help"},(d,n)->{
  String u=web.getUrl();if(n==0)web.reload();else if(n==1&&u!=null)external(Uri.parse(u));else if(n==2){if(u==null||u.contains("wp-admin")||u.contains("wp-login")||u.contains("?")){toast("Share the public website link instead: "+HOME);return;}startActivity(Intent.createChooser(new Intent(Intent.ACTION_SEND).setType("text/plain").putExtra(Intent.EXTRA_TEXT,u),"Share TAMFI page"));}else if(n==3)new AlertDialog.Builder(this).setTitle("Staff sign-in").setMessage("Use your existing WordPress staff account. Your permissions are controlled by the configured WordPress site. Use Lost your password? on the sign-in page if needed. Never share passwords or recovery links. Sign out through your WordPress account menu on shared phones.").setPositiveButton("OK",null).show();}).show();}
 private void saveDownload(String url,String disposition,String mime){
  if(!own(Uri.parse(url))){external(Uri.parse(url));return;}
  if(downloadUrl!=null){toast("Finish the current download first.");return;}
  downloadUrl=url;downloadCookie=CookieManager.getInstance().getCookie(url);
  Intent save=new Intent(Intent.ACTION_CREATE_DOCUMENT).addCategory(Intent.CATEGORY_OPENABLE).setType(mime==null||mime.isEmpty()?"application/octet-stream":mime).putExtra(Intent.EXTRA_TITLE,URLUtil.guessFileName(url,disposition,mime));
  try{startActivityForResult(save,SAVE_FILE);}catch(ActivityNotFoundException e){downloadUrl=null;downloadCookie=null;toast("No document saver is available. Use More → Open this page in browser.");}
 }
 @Override protected void onActivityResult(int request,int result,Intent data){super.onActivityResult(request,result,data);
  if(request==PICK_FILE){if(upload!=null){upload.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(result,data));upload=null;}}
  else if(request==SAVE_FILE){final String source=downloadUrl,cookie=downloadCookie;downloadUrl=null;downloadCookie=null;
   if(result!=RESULT_OK||data==null||data.getData()==null||source==null)return;
   final Uri destination=data.getData();status.setText("Saving download…");
   io.execute(()->{try{download(source,cookie,destination);runOnUiThread(()->status.setText("Download saved to your chosen location."));}catch(Exception e){runOnUiThread(()->status.setText("Download did not complete. Check your connection and try again."));}});
  }
 }
 private void download(String source,String cookie,Uri destination)throws IOException{
  String current=source;
  for(int attempt=0;attempt<6;attempt++){
   if(!own(Uri.parse(current)))throw new IOException("Unexpected download destination");
   HttpURLConnection c=(HttpURLConnection)new URL(current).openConnection();c.setInstanceFollowRedirects(false);c.setConnectTimeout(15000);c.setReadTimeout(30000);if(cookie!=null)c.setRequestProperty("Cookie",cookie);
   try{int code=c.getResponseCode();if(code==301||code==302||code==303||code==307||code==308){String next=c.getHeaderField("Location");if(next==null)throw new IOException("Missing redirect");current=new URL(new URL(current),next).toString();continue;}if(code!=200)throw new IOException("Download failed");
    try(InputStream in=c.getInputStream();OutputStream out=getContentResolver().openOutputStream(destination,"w")){if(out==null)throw new IOException("Cannot save file");byte[] b=new byte[16384];int n;while((n=in.read(b))!=-1)out.write(b,0,n);}return;
   }finally{c.disconnect();}
  }throw new IOException("Too many redirects");
 }
 private void toast(String text){Toast.makeText(this,text,Toast.LENGTH_LONG).show();}
 private int dp(int n){return Math.round(n*getResources().getDisplayMetrics().density);}
 @Override protected void onSaveInstanceState(Bundle state){super.onSaveInstanceState(state);web.saveState(state);}
 @Override protected void onPause(){super.onPause();CookieManager.getInstance().flush();}
 @Override public void onBackPressed(){if(web.canGoBack())web.goBack();else super.onBackPressed();}
 @Override protected void onDestroy(){if(upload!=null)upload.onReceiveValue(null);web.destroy();io.shutdown();super.onDestroy();}
}
